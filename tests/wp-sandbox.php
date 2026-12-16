<?php

declare(strict_types=1);

use Automattic\WooCommerce\Blocks\Package;
use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use Automattic\WooCommerce\Utilities\OrderUtil;
use IranPaymentGateways\Core\Plugin;
use IranPaymentGateways\Core\Registry;

if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local'
    || defined('IRPG_SANDBOX_SITE_URL') || !get_user_by('login', 'irpg-admin')) {
    exit(1);
}

$gateway = WC()->payment_gateways()->payment_gateways()['irpg_zarinpal'];
$option = $gateway->get_option_key();
$original = get_option($option);
$service = Plugin::sandboxCheckouts(Registry::registered())['irpg_zarinpal'];
$ledger = $service->ledger;
$checks = 0;
$orders = [];
$requests = [];
$check = static function ($value, $message) use (&$checks) {
    if (!$value) {
        throw new RuntimeException($message);
    }
    ++$checks;
};
$enable = static function () use ($gateway) {
    $gateway->set_post_data([
        $gateway->get_field_key('enabled') => '1',
        $gateway->get_field_key('environment') => 'sandbox',
        $gateway->get_field_key('title') => 'Demo',
        $gateway->get_field_key('description') => 'Synthetic',
        $gateway->get_field_key('logo_alt') => 'Demo logo',
    ]);
    $gateway->process_admin_options();
};

$authority = 'S' . bin2hex(random_bytes(17)) . '1';
$receipt = random_int(1000000000, 9999999999);
$timeout = false;
add_filter('pre_http_request', static function ($pre, $request, $url) use (&$requests, &$authority, &$receipt, &$timeout, $check) {
    if (!str_contains(wp_debug_backtrace_summary(), 'IranPaymentGateways')) {
        return new WP_Error('isolated');
    }
    $check(in_array($url, ['https://sandbox.zarinpal.com/pg/v4/payment/request.json', 'https://sandbox.zarinpal.com/pg/v4/payment/verify.json'], true), 'wrong endpoint');
    $body = json_decode($request['body'], true, flags: JSON_THROW_ON_ERROR);
    $requests[] = $body;
    $check($request['sslverify'] && $request['redirection'] === 0 && $body['amount'] === 12000, 'transport or amount');
    if ($timeout) {
        return new WP_Error('fixture_timeout');
    }
    $data = str_ends_with($url, '/request.json') ? ['code' => 100, 'authority' => $authority] : ['code' => 100, 'ref_id' => $receipt];
    return ['response' => ['code' => 200], 'body' => wp_json_encode(['data' => $data, 'errors' => []])];
}, 100, 3);

$make = static function ($kind) use (&$orders) {
    $order = new WC_Order();
    $order->set_currency('IRT');
    $order->set_payment_method('irpg_zarinpal');
    $order->set_total('1200.00');
    if ($kind === 'classic') {
        do_action('woocommerce_checkout_create_order', $order, ['payment_method' => 'irpg_zarinpal']);
    }
    if ($kind === 'blocks') {
        $order->set_status('checkout-draft');
        $order->save();
        do_action('woocommerce_store_api_checkout_update_order_from_request', $order, new WP_REST_Request('POST', '/wc/store/v1/checkout'));
        $order->set_status('pending');
    }
    $order->save();
    $orders[] = $order;
    return $order;
};

try {
    wp_set_current_user(get_user_by('login', 'irpg-admin')->ID);
    $_SERVER['HTTPS'] = 'on';
    add_filter('pre_option_home', static fn () => 'https://example.test');
    add_filter('woocommerce_currency', static fn () => 'IRR');
    $check($service->site() === null, 'HTTPS alone does not permit testing');
    define('IRPG_SANDBOX_SITE_URL', 'https://example.test');
    $check($service->site() !== null, 'explicit site marker');
    $check(!$gateway->is_available(), 'default disabled');
    $enable();
    $check($ledger->ready() && $ledger->install() && $gateway->is_available(), 'explicit enablement and repeatable schema');
    $blocks = Package::container()->get(PaymentMethodRegistry::class)->get_all_registered()['irpg_zarinpal'];
    $data = $blocks->get_payment_method_data();
    $check($blocks->is_active() && $blocks->get_payment_method_script_handles() === ['irpg-blocks'], 'blocks script');
    $check(array_keys($data) === ['title', 'description', 'logo', 'alt', 'supports', 'minimum', 'maximum', 'increment'] && $data['title'] === '[Sandbox] Demo'
        && str_contains($data['description'], 'Synthetic') && $data['alt'] === 'Demo logo', 'public appearance');
    $check(!$requests, 'no contact on enable or render');
    wp_set_current_user(0);
    $old = $make('old');
    do_action('woocommerce_checkout_create_order', $old, []);
    $old->save();
    $check($gateway->process_payment($old->get_id())['result'] === 'failure' && !$requests, 'existing order rejected');
    $order = $make('classic');
    $id = $order->get_id();
    $response = $gateway->process_payment($id);
    $check($response === ['result' => 'success', 'redirect' => 'https://sandbox.zarinpal.com/pg/StartPay/' . $authority], 'classic redirect');
    $check($requests[0]['callback_url'] === 'https://example.test/?wc-api=irpg_zarinpal', 'callback URL');
    $check($gateway->process_payment($id)['result'] === 'failure' && count($requests) === 1, 'no duplicate request');
    $query = 'wc-api=irpg_zarinpal&Authority=' . $authority . '&Status=OK';
    $check(!$service->confirm('POST', $query) && !$service->confirm('GET', $query . '&Status=OK'), 'malformed return');
    $check(!$service->confirm('GET', str_replace('Authority=S', 'Authority=A', $query)), 'production reference');
    $check(!$service->confirm('GET', $query . 'x') && !$service->confirm('GET', str_replace('=OK', '=NOK', $query)), 'status is not proof');
    $_SERVER['HTTPS'] = 'off';
    $check(!$service->confirm('GET', $query) && !$gateway->is_available() && count($requests) === 1, 'insecure site blocked');
    $_SERVER['HTTPS'] = 'on';
    update_option($option, ['enabled' => 'no', 'environment' => 'production']);
    $gateway->init_settings();
    $check(!$gateway->is_available() && $service->confirm('GET', $query), 'disable preserves verification');
    $check($requests[1]['merchant_id'] === $requests[0]['merchant_id'] && $requests[1]['authority'] === $authority, 'attempt binding');
    $check($service->confirm('GET', $query) && count($requests) === 2, 'repeat callback idempotent');
    $saved = wc_get_order($id);
    $check($saved->get_meta('_irpg_zarinpal_sandbox_result') === 'verified'
        && $saved->has_status('pending') && !$saved->is_paid() && !$saved->get_transaction_id(), 'test order never fulfilled');
    wp_set_current_user(get_user_by('login', 'irpg-admin')->ID);
    $enable();
    wp_set_current_user(0);
    foreach (['duplicate', 'changed', 'timeout'] as $case) {
        $authority = 'S' . bin2hex(random_bytes(17)) . '2';
        $order = $make('blocks');
        $id = $order->get_id();
        $timeout = $case === 'timeout';
        $started = $gateway->process_payment($id);
        if ($timeout) {
            $count = count($requests);
            $check($started['result'] === 'failure' && $gateway->process_payment($id)['result'] === 'failure' && count($requests) === $count, 'timeout blocks retry');
            continue;
        }
        $check($started['result'] === 'success', 'Blocks initialization');
        if ($case === 'changed') {
            ++$receipt;
            $order->set_total('5000');
            $order->save();
        }
        $check(!$service->confirm('GET', 'Authority=' . $authority . '&Status=OK'), $case);
        $check($ledger->find($service->site(), $authority)->state === 'review', 'review state');
        $check(!wc_get_order($id)->is_paid(), 'review never fulfilled');
    }
    $check(count($ledger->recent($service->site(), 1, $id, 'review')) === 1, 'report filters');
    WP_CLI::log(sprintf('Sandbox fixtures HPOS=%s WP=%s WC=%s PASS=%d FAIL=0',
        OrderUtil::custom_orders_table_usage_is_enabled() ? 'on' : 'off', get_bloginfo('version'), WC_VERSION, $checks));
} finally {
    update_option($option, $original, false);
    foreach ($orders as $test) {
        $test->delete(true);
    }
}
