<?php

declare(strict_types=1);

namespace IranPaymentGateways\WooCommerce;

final class SandboxReport
{
    private const SLUG = 'irpg-sandbox';

    public function __construct(private readonly ZarinPalSandbox $sandbox)
    {
    }

    public function register(): void
    {
        if (!$this->sandbox->site() || !$this->sandbox->ledger->ready()) {
            return;
        }
        $title = __('ZarinPal Sandbox', 'iran-payment-gateways');
        add_submenu_page('woocommerce', $title, $title, 'manage_woocommerce', self::SLUG, [$this, 'render']);
    }

    public function render(): void
    {
        $site = $this->sandbox->site();
        if (!current_user_can('manage_woocommerce') || !$site || !$this->sandbox->ledger->ready()) {
            return;
        }
        $states = [
            'requesting' => __('Request started', 'iran-payment-gateways'),
            'redirected' => __('Awaiting return', 'iran-payment-gateways'),
            'verifying' => __('Verifying', 'iran-payment-gateways'),
            'verified' => __('Verified test', 'iran-payment-gateways'),
            'review' => __('Needs review', 'iran-payment-gateways'),
        ];
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only pagination and filters.
        $page = isset($_GET['paged']) ? min(1000000, max(1, absint($_GET['paged']))) : 1;
        $orderId = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;
        $state = isset($_GET['state']) && is_string($_GET['state']) ? sanitize_key(wp_unslash($_GET['state'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $state = isset($states[$state]) ? $state : '';
        $rows = $this->sandbox->ledger->recent($site, $page, $orderId, $state);
        echo '<div class="wrap"><h1>' . esc_html__('ZarinPal Sandbox', 'iran-payment-gateways') . '</h1>';
        echo '<p>' . esc_html__('Test only. No money will be collected or order fulfilled.', 'iran-payment-gateways') . '</p>';
        echo '<form method="get"><input type="hidden" name="page" value="' . esc_attr(self::SLUG) . '">';
        echo '<label>' . esc_html__('Order ID', 'iran-payment-gateways') . ' <input type="number" min="1" name="order_id" value="' . esc_attr($orderId ? (string) $orderId : '') . '"></label> ';
        echo '<label>' . esc_html__('State', 'iran-payment-gateways') . ' <select name="state"><option value="">' . esc_html__('All', 'iran-payment-gateways') . '</option>';
        foreach ($states as $key => $label) {
            echo '<option value="' . esc_attr($key) . '" ' . selected($state, $key, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select></label> <button class="button">' . esc_html__('Filter', 'iran-payment-gateways') . '</button></form>';
        if (!$rows) {
            echo '<p>' . esc_html__('No matching test attempts.', 'iran-payment-gateways') . '</p>';
        } else {
            echo '<div style="overflow:auto"><table class="widefat striped"><thead><tr>';
            foreach ([__('Order ID', 'iran-payment-gateways'), __('State', 'iran-payment-gateways'), __('Test amount (IRR)', 'iran-payment-gateways'), __('Started (UTC)', 'iran-payment-gateways'), __('Updated (UTC)', 'iran-payment-gateways')] as $heading) {
                echo '<th scope="col">' . esc_html($heading) . '</th>';
            }
            echo '</tr></thead><tbody>';
            foreach (array_slice($rows, 0, 25) as $row) {
                $order = wc_get_order((int) $row->order_id);
                echo '<tr><th scope="row">';
                if ($order instanceof \WC_Order && current_user_can('edit_shop_order', $row->order_id)) {
                    echo '<a href="' . esc_url($order->get_edit_order_url()) . '">' . esc_html($row->order_id) . '</a>';
                } else {
                    echo esc_html($row->order_id);
                }
                echo '</th><td>' . esc_html($states[$row->state] ?? $row->state) . '</td><td>' . esc_html($row->rials) . '</td>';
                echo '<td>' . esc_html($row->created_utc) . '</td><td>' . esc_html($row->updated_utc) . '</td></tr>';
            }
            echo '</tbody></table></div>';
        }
        $url = add_query_arg(['page' => self::SLUG, 'order_id' => $orderId, 'state' => $state], admin_url('admin.php'));
        if ($page > 1) {
            echo '<a class="button" href="' . esc_url(add_query_arg('paged', $page - 1, $url)) . '">' . esc_html__('Previous', 'iran-payment-gateways') . '</a> ';
        }
        if (count($rows) > 25) {
            echo '<a class="button" href="' . esc_url(add_query_arg('paged', $page + 1, $url)) . '">' . esc_html__('Next', 'iran-payment-gateways') . '</a>';
        }
        echo '</div>';
    }
}
