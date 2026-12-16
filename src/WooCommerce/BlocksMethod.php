<?php

declare(strict_types=1);

namespace IranPaymentGateways\WooCommerce;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;
use IranPaymentGateways\Core\Provider;

final class BlocksMethod extends AbstractPaymentMethodType
{
    public function __construct(Provider $provider, private readonly string $file)
    {
        $this->name = $provider->id;
    }

    public function initialize(): void
    {
    }

    private function activeGateway(): ?SandboxGateway
    {
        if ($this->name !== ZarinPalSandbox::ID) {
            return null;
        }
        $gateway = WC()->payment_gateways()->payment_gateways()[$this->name] ?? null;
        return $gateway instanceof SandboxGateway && $gateway->is_available() ? $gateway : null;
    }

    public function is_active(): bool
    {
        return $this->activeGateway() !== null;
    }

    public function get_payment_method_script_handles(): array
    {
        if (!$this->is_active()) {
            return [];
        }
        $asset = require dirname($this->file) . '/build/blocks.asset.php';
        wp_register_script('irpg-blocks', plugins_url('build/blocks.js', $this->file), $asset['dependencies'], $asset['version'], true);
        return ['irpg-blocks'];
    }

    public function get_payment_method_data(): array
    {
        return $this->activeGateway()?->publicData() ?? [];
    }
}
