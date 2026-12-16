<?php

declare(strict_types=1);

if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') {
    exit(1);
}

update_option('woocommerce_default_country', 'IR');
update_option('woocommerce_currency', 'IRR');
update_option('woocommerce_coming_soon', 'no');
update_option('woocommerce_store_pages_only', 'no');
update_option('woocommerce_bacs_settings', ['enabled' => 'yes', 'title' => 'Local fixture transfer']);

$blockCheckout = get_page_by_path('checkout');
$blockMarkup = $blockCheckout instanceof WP_Post ? $blockCheckout->post_content : '';
if (!has_block('woocommerce/checkout', $blockMarkup)) {
    WP_CLI::error('The disposable store needs the original WooCommerce Checkout page at the checkout slug.');
}
$pages = [];
foreach (['CLASSIC' => '[woocommerce_checkout]', 'BLOCK' => $blockMarkup] as $name => $body) {
    $id = wp_insert_post([
        'post_title' => 'IRPG ' . $name . ' fixture',
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_content' => $body,
    ], true);
    if (is_wp_error($id)) {
        WP_CLI::error($id->get_error_message());
    }
    $pages[$name] = $id;
    WP_CLI::log('IRPG_BROWSER_' . $name . '=' . $id);
}
update_option('woocommerce_checkout_page_id', $pages['CLASSIC']);

$product = new WC_Product_Simple();
$product->set_name('IRPG local item');
$product->set_regular_price('10000');
$product->set_virtual(true);
$product->set_status('publish');
WP_CLI::log('IRPG_BROWSER_PRODUCT=' . $product->save());
