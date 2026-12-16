<?php

declare(strict_types=1);

namespace IranPaymentGateways\WooCommerce;

use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;
use IranPaymentGateways\Infrastructure\SandboxLedger;
use IranPaymentGateways\Infrastructure\WpJsonTransport;
use IranPaymentGateways\Providers\ZarinPal\ZarinPal;

final class ZarinPalSandbox
{
    public const ID = 'irpg_zarinpal';
    private const MESSAGE_TTL_SECONDS = 600;
    private const MARKER = '_irpg_zarinpal_sandbox_site';

    public function __construct(public readonly SandboxLedger $ledger)
    {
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
            && $this->site() !== null && $this->ledger->ready();
    }

    public function markCheckout(\WC_Order $order): void
    {
        // These hooks run before the first Classic save or during a Blocks draft.
        if (($order->get_id() && !$order->has_status('checkout-draft'))
            || $order->get_payment_method('edit') !== self::ID
            || !$this->enabled((array) get_option('woocommerce_irpg_zarinpal_settings'))) {
            return;
        }
        $order->update_meta_data(self::MARKER, $this->site());
    }

    private function matches(\WC_Order $order, string $site): bool
    {
        return $order->get_meta(self::MARKER, true, 'edit') === $site
            && $order->get_payment_method('edit') === self::ID
            && $order->has_status('pending') && $order->needs_payment()
            && !$order->is_paid() && !$order->get_date_paid('edit') && !$order->get_transaction_id('edit');
    }

    private function client(string $testUuid): ZarinPal
    {
        return new ZarinPal(
            new WpJsonTransport(ZarinPal::endpoints(Environment::SANDBOX)),
            Environment::SANDBOX,
            $testUuid
        );
    }

    public function initiate(int $id): ?string
    {
        $site = $this->site();
        if (!$site || !$this->enabled((array) get_option('woocommerce_irpg_zarinpal_settings'))) {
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
            $rials = $money->integerRials(ZarinPal::MAX_AMOUNT_IRR);
        } catch (\InvalidArgumentException | \OverflowException $e) {
            return null;
        }

        $uuid = wp_generate_uuid4();
        if (!$this->ledger->start($id, $site, $uuid, $currency, $rials)) {
            return null;
        }
        try {
            $client = $this->client($uuid);
            $authority = $client->request($money, home_url('/?wc-api=irpg_zarinpal'), 'WooCommerce Sandbox');
            if ($this->ledger->transition($id, 'requesting', 'redirected', hash('sha256', $authority))) {
                return $client->redirect($authority);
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
            $callback = ZarinPal::parseCallback(Environment::SANDBOX, $method, $query);
        } catch (PaymentError $e) {
            return false;
        }
        if ($callback['status'] !== 'OK') {
            return false;
        }
        $authority = $callback['authority'];
        $attempt = $this->ledger->find($site, $authority);
        if (!$attempt || !hash_equals($attempt->authority_hash, hash('sha256', $authority))) {
            return false;
        }
        if ($attempt->state === 'verified') {
            return true;
        }
        $id = (int) $attempt->order_id;
        if (!$this->ledger->transition($id, 'redirected', 'verifying')) {
            return false;
        }
        try {
            $money = Money::fromOrder((string) $attempt->rials, 'IRR');
            $receipt = $this->client($attempt->test_uuid)->verify($money, $authority, $authority);
            $digest = hash('sha256', $receipt->reference);
            $order = wc_get_order($id);
            $valid = $order instanceof \WC_Order && $this->matches($order, $site)
                && $attempt->currency === $order->get_currency('edit')
                && $money->rials === Money::fromOrder((string) $order->get_total('edit'), $attempt->currency)->rials;
            if ($this->ledger->transition($id, 'verifying', $valid ? 'verified' : 'review', $digest)) {
                if ($valid) {
                    $order->update_meta_data('_irpg_zarinpal_sandbox_result', 'verified');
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
        // Raw query required to detect duplicate parameters before PHP collapses them.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Strict, bounded protocol parser in parseCallback.
        $query = isset($_SERVER['QUERY_STRING']) ? wp_unslash($_SERVER['QUERY_STRING']) : '';
        $method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : '';
        $ok = $this->confirm($method, $query);
        $this->privateHeaders();
        $site = $this->site();
        if ($site) {
            $destination = home_url('/?wc-api=irpg_sandbox_result');
            if ($ok) {
                // This short-lived lookup conveys only a generic test outcome.
                $callback = ZarinPal::parseCallback(Environment::SANDBOX, $method, $query);
                $key = wp_hash('irpg-result|' . $site . '|' . $callback['authority']);
                set_transient('irpg_result_' . $key, $site, self::MESSAGE_TTL_SECONDS);
                $destination = add_query_arg('test', $key, $destination);
            }
            if (wp_safe_redirect($destination, 303)) {
                exit;
            }
        }
        $this->message($ok);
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
            esc_html__('ZarinPal Sandbox', 'iran-payment-gateways'),
            ['response' => $ok ? 200 : 400, 'link_url' => esc_url(home_url('/')), 'link_text' => esc_html__('Return to shop', 'iran-payment-gateways')]
        );
    }
}
