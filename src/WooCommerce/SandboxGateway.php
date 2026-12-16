<?php

declare(strict_types=1);

namespace IranPaymentGateways\WooCommerce;

use IranPaymentGateways\Core\Provider;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Providers\ZarinPal\ZarinPal;

final class SandboxGateway extends BlockedGateway
{
    public function __construct(Provider $provider, string $file, private readonly ZarinPalSandbox $sandbox)
    {
        parent::__construct($provider, $file);
        $this->supports = ['products'];
    }

    public function init_form_fields(): void
    {
        parent::init_form_fields();
        $this->form_fields = [
            'environment' => [
                'title' => __('Payment environment', 'iran-payment-gateways'),
                'type' => 'select',
                'default' => 'production',
                'options' => [
                    'production' => __('Production (blocked)', 'iran-payment-gateways'),
                    'sandbox' => __('Sandbox', 'iran-payment-gateways'),
                ],
                'description' => __('Sandbox requires an isolated HTTPS test site and IRPG_SANDBOX_SITE_URL in wp-config.php. Only use synthetic orders. No merchant credentials are needed.', 'iran-payment-gateways'),
            ],
            'enabled' => [
                'title' => __('Enable test checkout', 'iran-payment-gateways'),
                'type' => 'checkbox',
                'default' => 'no',
                'label' => __('Allow ZarinPal Sandbox on this isolated test site. Orders stay unpaid.', 'iran-payment-gateways'),
            ],
        ] + $this->form_fields;
    }

    protected function cleanSettings(array $input, bool $native): array
    {
        $settings = parent::cleanSettings($input, $native);
        // REST may disable an existing test configuration, but activation requires the native form.
        $source = $native ? $input : (array) get_option($this->get_option_key());
        $settings['environment'] = ($source['environment'] ?? '') === 'sandbox' ? 'sandbox' : 'production';
        if (($input['enabled'] ?? '') === 'yes' && ($source['enabled'] ?? '') === 'yes') {
            if ($settings['environment'] === 'sandbox' && $this->sandbox->site() && $this->sandbox->ledger->install()) {
                $settings['enabled'] = 'yes';
            } elseif ($native) {
                \WC_Admin_Settings::add_error(__('Enablement blocked. Select Sandbox and check the isolated site URL, HTTPS, environment and database permissions.', 'iran-payment-gateways'));
            }
        }
        return $settings;
    }

    protected function refreshPublicAppearance(): void
    {
        parent::refreshPublicAppearance();
        if ($this->enabled === 'yes') {
            $this->title = '[' . __('Sandbox', 'iran-payment-gateways') . '] ' . $this->title;
            $this->description = __('Test only. No money will be collected or order fulfilled.', 'iran-payment-gateways') . "\n" . $this->description;
        }
    }

    protected function ready(): bool
    {
        return $this->sandbox->enabled($this->settings);
    }

    public function needs_setup(): bool
    {
        return !$this->ready();
    }

    public function is_available(): bool
    {
        if (!$this->ready() || is_checkout_pay_page()) {
            return false;
        }
        try {
            $cart = WC()->cart;
            $total = $cart && !$cart->is_empty() ? (string) $cart->get_total('edit') : '1';
            Money::fromOrder($total, get_woocommerce_currency())->integerRials(ZarinPal::MAX_AMOUNT_IRR);
            return true;
        } catch (\InvalidArgumentException | \OverflowException $e) {
            return false;
        }
    }

    public function process_payment($order_id): array
    {
        if ($this->ready() && !is_checkout_pay_page()) {
            $redirect = $this->sandbox->initiate((int) $order_id);
            if ($redirect !== null) {
                return ['result' => 'success', 'redirect' => $redirect];
            }
        }
        return parent::process_payment($order_id);
    }

    public function publicData(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'logo' => $this->get_option('hide_logo') === 'yes' ? '' : $this->logoUrl(),
            'alt' => (string) $this->get_option('logo_alt'),
            'supports' => ['products'],
        ];
    }
}
