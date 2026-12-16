<?php

declare(strict_types=1);

namespace IranPaymentGateways\WooCommerce;

use IranPaymentGateways\Contracts\SandboxProvider;
use IranPaymentGateways\Core\Provider;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;
use IranPaymentGateways\Infrastructure\SandboxLedger;

final class SandboxCheckout
{
    private const MESSAGE_TTL_SECONDS = 600;

    public function __construct(
        public readonly SandboxLedger $ledger,
        public readonly SandboxProvider $profile,
        private readonly Provider $provider,
    ) {
    }

    public function title(): string
    {
        /* translators: %s: payment provider name. */
        return sprintf(__('%s Sandbox', 'iran-payment-gateways'), $this->provider->name());
    }

    public function site(): ?string
    {
        if (!defined('IRPG_SANDBOX_SITE_URL') || !is_string(IRPG_SANDBOX_SITE_URL)
            || !in_array(wp_get_environment_type(), ['local', 'development', 'staging'], true)
            || !is_ssl() || !str_starts_with(IRPG_SANDBOX_SITE_URL, 'https://')
            || IRPG_SANDBOX_SITE_URL !== untrailingslashit((string) get_option('home'))
            || IRPG_SANDBOX_SITE_URL !== untrailingslashit(home_url())) {
            return null;
        }
        return hash('sha256', get_current_blog_id() . '|' . IRPG_SANDBOX_SITE_URL);
    }

    public function enabled(array $settings): bool
    {
        return ($settings['enabled'] ?? '') === 'yes' && ($settings['environment'] ?? '') === 'sandbox'
            && $this->canConfigure() && $this->ledger->ready();
    }

    public function canConfigure(): bool
    {
        return $this->site() !== null && $this->profile->credentialFingerprint() !== null;
    }

    private function settings(): array
    {
        return (array) get_option('woocommerce_' . $this->provider->id . '_settings');
    }

    private function marker(): string
    {
        return '_' . $this->provider->id . '_sandbox_site';
    }

    public function markCheckout(\WC_Order $order): void
    {
        // These hooks run before the first Classic save or during a Blocks draft.
        if (($order->get_id() && !$order->has_status('checkout-draft'))
            || $order->get_payment_method('edit') !== $this->provider->id
            || !$this->enabled($this->settings())) {
            return;
        }
        $order->update_meta_data($this->marker(), $this->site());
    }

    private function matches(\WC_Order $order, string $site): bool
    {
        return $order->get_meta($this->marker(), true, 'edit') === $site
            && $order->get_payment_method('edit') === $this->provider->id
            && $order->has_status('pending') && $order->needs_payment()
            && !$order->is_paid() && !$order->get_date_paid('edit') && !$order->get_transaction_id('edit');
    }

    public function initiate(int $id): ?string
    {
        $site = $this->site();
        $credential = $this->profile->credentialFingerprint();
        if (!$site || $credential === null || !$this->enabled($this->settings())) {
            return null;
        }
        $order = wc_get_order($id);
        if (!$order instanceof \WC_Order || !$this->matches($order, $site)
            || (int) $order->get_customer_id('edit') !== get_current_user_id()) {
            return null;
        }
        $currency = $order->get_currency('edit');
        try {
            $money = Money::fromOrder((string) $order->get_total('edit'), $currency);
            $rials = $money->integerRials($this->profile->maximum());
            if ($rials < $this->profile->minimum() || $rials % $this->profile->increment() !== 0) {
                return null;
            }
        } catch (\InvalidArgumentException | \OverflowException $e) {
            return null;
        }

        $uuid = wp_generate_uuid4();
        if (!$this->ledger->start($id, $site, $uuid, $currency, $rials, $credential)) {
            return null;
        }
        try {
            $callback = add_query_arg('wc-api', $this->provider->id, home_url('/'));
            $payment = $this->profile->request($money, $uuid, $callback);
            if ($this->ledger->transition($id, 'requesting', 'redirected', $this->ledger->digest($payment['authority']))) {
                return $payment['redirect'];
            }
        } catch (PaymentError $e) {
            // The request may have reached the service. Never issue an automatic retry.
        }
        $this->ledger->transition($id, 'requesting', 'review');
        return null;
    }

    /** Checkout may have been disabled since initiation. Only the original site may verify. */
    public function confirm(string $method, string $query): bool
    {
        $site = $this->site();
        if (!$site || !$this->ledger->ready()) {
            return false;
        }
        try {
            $callback = $this->profile->callback($method, $query);
        } catch (PaymentError $e) {
            return false;
        }
        if (!$callback) {
            return false;
        }
        $authority = $callback['authority'];
        $attempt = $this->ledger->find($site, $authority);
        if (!$attempt || !hash_equals($attempt->authority_hash, $this->ledger->digest($authority))
            || ($callback['order'] !== null && !hash_equals($attempt->test_uuid, $callback['order']))) {
            return false;
        }
        if ($attempt->state === 'verified') {
            return true;
        }
        $credential = $this->profile->credentialFingerprint();
        if ($credential === null || !hash_equals((string) ($attempt->credential_hash ?? ''), $credential)) {
            return false;
        }
        $id = (int) $attempt->order_id;
        if (!$this->ledger->transition($id, 'redirected', 'verifying')) {
            return false;
        }
        try {
            $money = Money::fromOrder((string) $attempt->rials, 'IRR');
            $receipt = $this->profile->verify($money, $attempt->test_uuid, $authority);
            $digest = $this->ledger->digest($receipt);
            $order = wc_get_order($id);
            $valid = $order instanceof \WC_Order && $this->matches($order, $site)
                && $attempt->currency === $order->get_currency('edit')
                && $money->rials === Money::fromOrder((string) $order->get_total('edit'), $attempt->currency)->rials;
            if ($this->ledger->transition($id, 'verifying', $valid ? 'verified' : 'review', $digest)) {
                if ($valid) {
                    $order->update_meta_data('_' . $this->provider->id . '_sandbox_result', 'verified');
                    $order->save_meta_data();
                }
                return $valid;
            }
        } catch (PaymentError | \InvalidArgumentException | \OverflowException $e) {
            // No conclusive response or an invalid order snapshot.
        }
        $this->ledger->transition($id, 'verifying', 'review');
        return false;
    }

    public function receive(): void
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : '';
        $ok = $this->confirm($method, $this->rawReturn($method));
        $this->privateHeaders();
        $site = $this->site();
        if ($site) {
            $destination = home_url('/?wc-api=irpg_sandbox_result');
            if ($ok) {
                // This short-lived lookup conveys only a generic test outcome.
                $key = str_replace('-', '', wp_generate_uuid4());
                set_transient('irpg_result_' . $key, $site, self::MESSAGE_TTL_SECONDS);
                $destination = add_query_arg('test', $key, $destination);
            }
            if (wp_safe_redirect($destination, 303)) {
                exit;
            }
        }
        $this->message($ok);
    }

    private function rawReturn(string $method): string
    {
        if ($method === 'GET') {
            // Read the original parameters so protocol validation can reject duplicate keys.
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Bounded and parsed by the provider contract.
            return isset($_SERVER['QUERY_STRING']) ? wp_unslash($_SERVER['QUERY_STRING']) : '';
        }
        $type = isset($_SERVER['CONTENT_TYPE']) ? sanitize_text_field(wp_unslash($_SERVER['CONTENT_TYPE'])) : '';
        if ($method !== 'POST' || strtolower(trim(explode(';', $type, 2)[0])) !== 'application/x-www-form-urlencoded') {
            return '';
        }
        $body = file_get_contents('php://input', false, null, 0, 4097);
        return is_string($body) ? $body : '';
    }

    public function result(): void
    {
        $this->privateHeaders();
        $site = $this->site();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only, expiring receipt-free message.
        $key = isset($_GET['test']) && is_string($_GET['test']) ? sanitize_key(wp_unslash($_GET['test'])) : '';
        $this->message($site && preg_match('/\A[a-f0-9]{32}\z/D', $key) && get_transient('irpg_result_' . $key) === $site);
    }

    private function privateHeaders(): void
    {
        nocache_headers();
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
    }

    private function message(bool $ok): void
    {
        wp_die(
            $ok ? esc_html__('Sandbox verified. No money was collected. The order remains unpaid.', 'iran-payment-gateways')
                : esc_html__('Sandbox result unconfirmed. No payment was recorded.', 'iran-payment-gateways'),
            esc_html__('Payment Sandbox', 'iran-payment-gateways'),
            ['response' => $ok ? 200 : 400, 'link_url' => esc_url(home_url('/')), 'link_text' => esc_html__('Return to shop', 'iran-payment-gateways')]
        );
    }
}
