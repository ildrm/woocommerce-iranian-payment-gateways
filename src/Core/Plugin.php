<?php

declare(strict_types=1);

namespace IranPaymentGateways\Core;

use IranPaymentGateways\WooCommerce\BlockedGateway;
use IranPaymentGateways\WooCommerce\BlocksMethod;
use IranPaymentGateways\Infrastructure\SandboxLedger;
use IranPaymentGateways\Infrastructure\WpJsonTransport;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Providers\AqayePardakht\AqayePardakht;
use IranPaymentGateways\Providers\AqayePardakht\SandboxProfile as AqayePardakhtSandboxProfile;
use IranPaymentGateways\Providers\IranDargah\IranDargah;
use IranPaymentGateways\Providers\IranDargah\SandboxProfile as IranDargahSandboxProfile;
use IranPaymentGateways\Providers\ZarinPal\ZarinPal;
use IranPaymentGateways\Providers\ZarinPal\SandboxProfile as ZarinPalSandboxProfile;
use IranPaymentGateways\WooCommerce\SandboxCheckout;
use IranPaymentGateways\WooCommerce\SandboxGateway;
use IranPaymentGateways\WooCommerce\SandboxReport;

final class Plugin
{
    public static function boot(string $file): void
    {
        add_action('init', static function () use ($file): void {
            load_plugin_textdomain('iran-payment-gateways', false, dirname(plugin_basename($file)) . '/languages');
        }, 0);

        if (!class_exists(\WC_Payment_Gateway::class) || !defined('WC_VERSION') || version_compare(WC_VERSION, '9.0', '<')) {
            add_action('admin_notices', [self::class, 'dependencyNotice']);
            return;
        }

        $providers = Registry::registered();
        $checkouts = self::sandboxCheckouts($providers);
        foreach ($checkouts as $id => $sandbox) {
            add_action('woocommerce_checkout_create_order', [$sandbox, 'markCheckout']);
            add_action('woocommerce_store_api_checkout_update_order_from_request', [$sandbox, 'markCheckout']);
            add_action('woocommerce_api_' . $id, [$sandbox, 'receive']);
            $slug = $id === 'irpg_zarinpal' ? 'irpg-sandbox' : str_replace('_', '-', $id) . '-sandbox';
            add_action('admin_menu', [new SandboxReport($sandbox, $slug), 'register'], 60);
        }
        add_action('woocommerce_api_irpg_sandbox_result', [$checkouts['irpg_zarinpal'], 'result']);
        add_filter('woocommerce_payment_gateways', static function (array $gateways) use ($providers, $file, $checkouts): array {
            foreach ($providers as $provider) {
                $gateways[] = isset($checkouts[$provider->id])
                    ? new SandboxGateway($provider, $file, $checkouts[$provider->id])
                    : new BlockedGateway($provider, $file);
            }
            return $gateways;
        });

        add_action('woocommerce_blocks_payment_method_type_registration', static function ($registry) use ($providers, $file): void {
            foreach ($providers as $provider) {
                $registry->register(new BlocksMethod($provider, $file));
            }
        });

        add_action('admin_enqueue_scripts', static function (string $hook) use ($providers, $file): void {
            // The WooCommerce screen and a known section scope the media picker.
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen selection.
            $section = isset($_GET['section']) && is_string($_GET['section']) ? sanitize_key(wp_unslash($_GET['section'])) : '';
            if ($hook !== 'woocommerce_page_wc-settings' || !isset($providers[$section]) || !current_user_can('manage_woocommerce')) {
                return;
            }
            wp_enqueue_media();
            $asset = require dirname($file) . '/build/admin.asset.php';
            wp_enqueue_script('irpg-admin', plugins_url('build/admin.js', $file), $asset['dependencies'], $asset['version'], true);
        });
    }

    /** @param array<string, Provider> $providers
     * @return array<string, SandboxCheckout>
     */
    public static function sandboxCheckouts(array $providers): array
    {
        $environment = Environment::SANDBOX;
        $token = defined('IRPG_IRANDARGAH_SANDBOX_TOKEN') && is_string(IRPG_IRANDARGAH_SANDBOX_TOKEN)
            ? IRPG_IRANDARGAH_SANDBOX_TOKEN : '';
        return [
            'irpg_zarinpal' => new SandboxCheckout(
                new SandboxLedger('irpg_zarinpal', ZarinPal::API_VERSION),
                new ZarinPalSandboxProfile(new WpJsonTransport(ZarinPal::endpoints($environment))),
                $providers['irpg_zarinpal']
            ),
            'irpg_irandargah' => new SandboxCheckout(
                new SandboxLedger('irpg_irandargah', IranDargah::API_VERSION),
                new IranDargahSandboxProfile(new WpJsonTransport(IranDargah::endpoints($environment)), $token),
                $providers['irpg_irandargah']
            ),
            'irpg_aqayepardakht' => new SandboxCheckout(
                new SandboxLedger('irpg_aqayepardakht', AqayePardakht::API_VERSION),
                new AqayePardakhtSandboxProfile(new WpJsonTransport(AqayePardakht::endpoints())),
                $providers['irpg_aqayepardakht']
            ),
        ];
    }

    public static function dependencyNotice(): void
    {
        if (current_user_can('activate_plugins')) {
            echo '<div class="notice notice-error"><p>';
            esc_html_e('Iran Payment Gateways requires WooCommerce 9.0 or above.', 'iran-payment-gateways');
            echo '</p></div>';
        }
    }
}
