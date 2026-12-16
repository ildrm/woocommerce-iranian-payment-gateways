<?php

declare(strict_types=1);

use Automattic\WooCommerce\Blocks\Package;
use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use Automattic\WooCommerce\Utilities\OrderUtil;

if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') {
    exit(1);
}

$mode = $args[0] ?? 'initial';
$failures = 0;
$passes = 0;

$check = static function (bool $valid, string $message) use (&$failures, &$passes): void {
    if (!$valid) {
        ++$failures;
        WP_CLI::warning($message);
        return;
    }
    ++$passes;
    WP_CLI::log('PASS ' . $message);
};

$admin = get_user_by('login', 'irpg-admin');
if (!$admin) {
    WP_CLI::error('Run on the disposable IRPG fixture site.');
}
wp_set_current_user($admin->ID);
$network = [];
add_filter('pre_http_request', static function ($pre, $request, $url) use (&$network) {
    $network[] = ['host' => wp_parse_url($url, PHP_URL_HOST), 'caller' => wp_debug_backtrace_summary()];
    return new WP_Error('irpg_isolated_test');
}, 50, 3);

$allGateways = WC()->payment_gateways()->payment_gateways();
$gateways = array_filter($allGateways, static fn ($gateway): bool => str_starts_with($gateway->id, 'irpg_'));
$check(count($gateways) === 42, '42 distinct native methods');
$check(count(array_filter($gateways, static fn ($gateway): bool => $gateway->enabled === 'no' && !$gateway->is_available())) === 42, 'every method reports disabled and unavailable');

$methodRegistry = Package::container()->get(PaymentMethodRegistry::class);
$blockMethods = array_filter($methodRegistry->get_all_registered(), static fn ($method): bool => str_starts_with($method->get_name(), 'irpg_'));
$check(count($blockMethods) === 42, '42 registered Blocks integrations');
$check(count(array_filter($blockMethods, static fn ($method): bool => !$method->is_active() && $method->get_payment_method_data() === [])) === 42, 'all Blocks methods inactive and expose no configuration');
$check(array_intersect_key(WC()->payment_gateways()->get_available_payment_gateways(), $gateways) === [], 'Classic availability excludes all catalog entries');

$gateway = $gateways['irpg_zarinpal'];
$other = $gateways['irpg_mellat'];
$opt = $gateway->get_option_key();
if ($mode === 'initial') {
    $check(get_option($opt, null) === null, 'fresh activation writes no gateway settings');
    $order = wc_create_order();
    $order->set_currency('IRR');
    $order->set_total('12000');
    $order->save();

    update_option($opt, ['enabled' => 'yes'], false);
    $gateway->init_settings();
    $check($gateway->enabled === 'no' && !$gateway->is_available(), 'a forced database enablement remains blocked');
    $check($gateway->process_payment($order->get_id()) === ['result' => 'failure'], 'direct process_payment fails closed');
    $check(wc_get_order($order->get_id())->has_status('pending'), 'blocked processing leaves the fixture order pending');
    $order->delete(true);

    $gateway->set_post_data([
        $gateway->get_field_key('title') => 'Custom title',
        $gateway->get_field_key('description') => "A line\nSecond line",
        $gateway->get_field_key('logo_id') => 'https://example.test/image.png',
        $gateway->get_field_key('hide_logo') => '1',
    ]);
    $check($gateway->process_admin_options(), 'native appearance settings save');
    $saved = get_option($opt);
    $check($saved['title'] === 'Custom title' && $saved['description'] === "A line\nSecond line", 'custom text persists including line breaks');
    $check($saved['logo_id'] === '0' && $gateway->get_icon() === '', 'external logo rejected and hide control applied');
    $check($other->get_option('title', $other->method_title) === $other->method_title, 'another provider remains independent');

    $media = wp_upload_bits('irpg-fixture.png', null, file_get_contents(WP_PLUGIN_DIR . '/iran-payment-gateways/assets/payment.png'));
    if ($media['error']) {
        WP_CLI::error($media['error']);
    }
    $attachment = wp_insert_attachment(['post_mime_type' => 'image/png', 'post_status' => 'inherit'], $media['file']);
    $gateway->set_post_data([
        $gateway->get_field_key('title') => 'Custom title',
        $gateway->get_field_key('logo_id') => (string) $attachment,
        $gateway->get_field_key('logo_alt') => "Shop's logo",
    ]);
    $gateway->process_admin_options();
    $check(str_contains($gateway->get_icon(), 'irpg-fixture.png') && str_contains($gateway->get_icon(), 'Shop&#039;s logo'), 'local media logo and escaped alternative text render');
    wp_delete_attachment($attachment, true);
    $check(str_contains($gateway->get_icon(), '/assets/payment.png'), 'deleted logo falls back to local neutral asset');

    $gateway->set_post_data([$gateway->get_field_key('restore_appearance') => '1']);
    $check($gateway->process_admin_options() && get_option($opt)['title'] === '', 'restore clears overrides');
    $gateway->set_post_data([$gateway->get_field_key('title') => 'Retained title']);
    $gateway->process_admin_options();

    $request = new WP_REST_Request('PUT', '/wc/v3/payment_gateways/irpg_zarinpal');
    $request->set_body_params(['enabled' => true, 'title' => 'Retained title']);
    $response = rest_do_request($request);
    $check($response->get_status() === 200 && $response->get_data()['enabled'] === false && get_option($opt)['enabled'] === 'no', 'WooCommerce REST write cannot enable a blocked method');

    wp_set_current_user(0);
    $unauthorized = rest_do_request($request);
    $check(in_array($unauthorized->get_status(), [401, 403], true) && !$gateway->process_admin_options(), 'anonymous REST and method saves denied');
    wp_set_current_user($admin->ID);
}
if ($mode !== 'initial') {
    $check(get_option($opt)['title'] === 'Retained title', 'reload or reactivation preserves saved settings');
}
$pluginRequests = array_filter($network, static fn (array $entry): bool => str_contains($entry['caller'], 'IranPaymentGateways'));
$check($pluginRequests === [], 'catalog checks issue no outbound WordPress HTTP requests from this plugin');
foreach ($network as $external) {
    WP_CLI::log('Blocked background request from WordPress or WooCommerce to ' . $external['host']);
}
WP_CLI::log(sprintf('%s HPOS=%s WP=%s WC=%s PHP=%s PASS=%d FAIL=%d', $mode,
    OrderUtil::custom_orders_table_usage_is_enabled() ? 'on' : 'off', get_bloginfo('version'), WC_VERSION, PHP_VERSION, $passes, $failures));
if ($failures > 0) {
    WP_CLI::halt(1);
}
