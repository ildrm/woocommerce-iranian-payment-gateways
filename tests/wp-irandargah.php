<?php

declare(strict_types=1);

use Automattic\WooCommerce\Blocks\Package;
use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use Automattic\WooCommerce\Utilities\OrderUtil;
use IranPaymentGateways\Core\Plugin;
use IranPaymentGateways\Core\Registry;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Infrastructure\WpJsonTransport;
use IranPaymentGateways\Providers\IranDargah\IranDargah;
use IranPaymentGateways\Providers\IranDargah\SandboxProfile;
use IranPaymentGateways\WooCommerce\SandboxCheckout;

if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local'
    || !defined('WP_HTTP_BLOCK_EXTERNAL') || !WP_HTTP_BLOCK_EXTERNAL
    || defined('IRPG_SANDBOX_SITE_URL') || !defined('IRPG_IRANDARGAH_SANDBOX_TOKEN')
    || IRPG_IRANDARGAH_SANDBOX_TOKEN !== 'idg_test_irpg_synthetic_fixture'
    || !get_user_by('login', 'irpg-admin')) {
    exit(1);
}

$providers = Registry::registered();
$services = Plugin::sandboxCheckouts($providers);
$service = $services['irpg_irandargah'];
$ledger = $service->ledger;
$gateway = WC()->payment_gateways()->payment_gateways()['irpg_irandargah'];
$key = $gateway->get_option_key();
$original = get_option($key);
$checks = 0;
$orders = [];
$requests = [];
$check = static function (bool $valid, string $message) use (&$checks): void {
    if (!$valid) {
        throw new RuntimeException($message);
    }
    ++$checks;
};

$authority = 'A' . bin2hex(random_bytes(16));
$reference = (string) random_int(1000000000, 9999999999);
$host = 'https://sandbox.irandargah.com';
add_filter('pre_http_request', static function ($pre, $request, $url) use ($host, &$authority, $reference, &$requests, $check) {
    if (!str_contains(wp_debug_backtrace_summary(), 'IranPaymentGateways')) {
        return new WP_Error('isolated');
    }

    $check(in_array($url, IranDargah::endpoints(Environment::SANDBOX), true), 'sandbox host only');
    $check($request['headers']['Authorization'] === 'Bearer idg_test_irpg_synthetic_fixture' && $request['sslverify'], 'authorized test transport');
    $body = json_decode($request['body'], true, flags: JSON_THROW_ON_ERROR);
    $check($body['amount'] === 123456, 'authoritative rial amount');
    $requests[] = $body;
    if ($url === $host . '/v2/payments') {
        $check($body['action'] === 'GET' && $body['direct_verify'] === false && $request['headers']['Idempotency-Key'] === $body['order_id'], 'browser callback and idempotency options');
        $check($body['callback_url'] === 'https://example.test/?wc-api=irpg_irandargah', 'provider-specific return route');
        $data = ['transaction' => ['authority' => $authority, 'gateway_url' => $host . '/startpay/' . $authority]];
    } else {
        $check($body['authority'] === $authority, 'authority request binding');
        $data = ['verification' => ['authority' => $authority, 'amount' => 123456, 'ref_id' => $reference]];
    }
    return ['response' => ['code' => 200], 'body' => wp_json_encode(['success' => true, 'status_code' => 200, 'data' => $data])];
}, 100, 3);

try {
    $_SERVER['HTTPS'] = 'on';
    add_filter('pre_option_home', static fn () => 'https://example.test');
    add_filter('woocommerce_currency', static fn () => 'IRR');
    define('IRPG_SANDBOX_SITE_URL', 'https://example.test');
    $check($service->canConfigure(), 'isolated site and test token');
    $check(!$gateway->is_available(), 'default disabled');
    wp_set_current_user(get_user_by('login', 'irpg-admin')->ID);
    $gateway->set_post_data([
        $gateway->get_field_key('enabled') => '1',
        $gateway->get_field_key('environment') => 'sandbox',
        $gateway->get_field_key('title') => 'ID Sandbox fixture',
    ]);
    $gateway->process_admin_options();
    $check($ledger->ready() && $gateway->is_available(), 'explicit enablement and schema migration');
    $blocks = Package::container()->get(PaymentMethodRegistry::class)->get_all_registered()['irpg_irandargah'];
    $data = $blocks->get_payment_method_data();
    $check($blocks->is_active() && $blocks->get_payment_method_script_handles() === ['irpg-blocks'], 'native Blocks method');
    $check($data['title'] === '[Sandbox] ID Sandbox fixture' && $data['minimum'] === 100000 && $data['maximum'] === 10000000, 'Blocks Sandbox eligibility');
    $check(!str_contains(wp_json_encode($data), 'idg_test_') && !$requests, 'public data and no contact on settings render');
    $check(has_action('woocommerce_api_irpg_irandargah'), 'registered provider callback');

    wp_set_current_user(0);
    foreach (['classic', 'blocks'] as $checkout) {
        $authority = 'A' . bin2hex(random_bytes(16));
        $order = new WC_Order();
        $order->set_currency('IRR');
        $order->set_total('123456');
        $order->set_payment_method('irpg_irandargah');
        if ($checkout === 'classic') {
            do_action('woocommerce_checkout_create_order', $order, ['payment_method' => 'irpg_irandargah']);
        } else {
            $order->set_status('checkout-draft');
            $order->save();
            do_action('woocommerce_store_api_checkout_update_order_from_request', $order, new WP_REST_Request('POST', '/wc/store/v1/checkout'));
            $order->set_status('pending');
        }
        $order->save();
        $orders[] = $order;
        $before = count($requests);
        $check($gateway->process_payment($order->get_id()) === [
            'result' => 'success', 'redirect' => $host . '/startpay/' . $authority,
        ], $checkout . ' provider handoff');
        $check($gateway->process_payment($order->get_id())['result'] === 'failure' && count($requests) === $before + 1, 'no repeat request');
        $query = 'wc-api=irpg_irandargah&status_code=201&authority=' . $authority . '&order_id=';
        $orderReference = $requests[$before]['order_id'];
        $match = $query . $orderReference . '&amount=1';
        $check(!$service->confirm('GET', $query . 'another-order'), 'wrong callback order rejected');
        $check(!$services['irpg_zarinpal']->confirm('GET', 'Authority=' . $authority . '&Status=OK'), 'cross-provider callback rejected');
        $rotated = new SandboxCheckout($ledger, new SandboxProfile(
            new WpJsonTransport(IranDargah::endpoints(Environment::SANDBOX)), 'idg_test_rotated_fixture'
        ), $providers['irpg_irandargah']);
        $check(!$rotated->confirm('GET', $match) && count($requests) === $before + 1, 'rotated token must not verify old attempt');

        $expected = $checkout === 'classic';
        $check($service->confirm('GET', $match) === $expected, 'bound provider response or duplicate receipt');
        $check($service->confirm('GET', $match) === $expected && count($requests) === $before + 2, 'idempotent return');
        $saved = wc_get_order($order->get_id());
        $check(!$saved->is_paid() && $saved->has_status('pending') && !$saved->get_transaction_id(), 'no financial fulfillment');
        $check($saved->get_meta('_irpg_irandargah_sandbox_result') === ($expected ? 'verified' : ''), 'test metadata');
        $check($ledger->find($service->site(), $authority)->state === ($expected ? 'verified' : 'review'), 'provider ledger state');
    }

    WP_CLI::log(sprintf('IranDargah fixtures HPOS=%s WP=%s WC=%s PASS=%d FAIL=0',
        OrderUtil::custom_orders_table_usage_is_enabled() ? 'on' : 'off', get_bloginfo('version'), WC_VERSION, $checks));
} finally {
    if ($original === false) {
        delete_option($key);
    } else {
        update_option($key, $original, false);
    }
    foreach ($orders as $test) {
        $test->delete(true);
    }
}
