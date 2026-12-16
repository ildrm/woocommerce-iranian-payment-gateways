<?php

declare(strict_types=1);

namespace IranPaymentGateways\WooCommerce;

use IranPaymentGateways\Core\Provider;

class BlockedGateway extends \WC_Payment_Gateway
{
    private const LOGO_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    public function __construct(private readonly Provider $provider, private readonly string $pluginFile)
    {
        $this->id = $provider->id;
        $this->method_title = $provider->name();
        $this->method_description = $provider->blocker();
        $this->supports = [];
        $this->init_form_fields();
        $this->init_settings();
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
        add_filter('woocommerce_gateway_' . $this->id . '_settings_values', [$this, 'filterRestSettings']);
    }

    public function needs_setup(): bool
    {
        return true;
    }

    public function init_settings(): void
    {
        parent::init_settings();
        $this->applySettings();
    }

    protected function applySettings(): void
    {
        $this->settings['enabled'] = $this->ready() ? 'yes' : 'no';
        $this->enabled = $this->settings['enabled'];
        $this->refreshPublicAppearance();
    }

    protected function ready(): bool
    {
        return false;
    }

    public function is_available(): bool
    {
        return false;
    }

    public function process_payment($order_id): array
    {
        if (function_exists('wc_add_notice') && WC()->session) {
            wc_add_notice(__('This payment method is unavailable. Please choose another method.', 'iran-payment-gateways'), 'error');
        }
        return ['result' => 'failure'];
    }

    public function init_form_fields(): void
    {
        $this->form_fields = [
            'title' => [
                'title' => __('Checkout title', 'iran-payment-gateways'),
                'type' => 'text',
                'default' => '',
                'placeholder' => $this->provider->name(),
                'custom_attributes' => ['maxlength' => '120'],
            ],
            'description' => [
                'title' => __('Checkout description', 'iran-payment-gateways'),
                'type' => 'textarea',
                'default' => '',
                'description' => $this->defaultDescription(),
                'custom_attributes' => ['maxlength' => '800'],
            ],
            'logo_id' => [
                'title' => __('Logo from the Media Library', 'iran-payment-gateways'),
                'type' => 'irpg_image',
                'default' => '0',
            ],
            'logo_alt' => [
                'title' => __('Logo alternative text', 'iran-payment-gateways'),
                'type' => 'text',
                'default' => '',
                'custom_attributes' => ['maxlength' => '120'],
            ],
            'hide_logo' => [
                'title' => __('Logo visibility', 'iran-payment-gateways'),
                'type' => 'checkbox',
                'label' => __('Hide the logo', 'iran-payment-gateways'),
                'default' => 'no',
            ],
            'restore_appearance' => [
                'title' => __('Restore appearance', 'iran-payment-gateways'),
                'type' => 'checkbox',
                'label' => __('Restore the default title, description, and logo when saving.', 'iran-payment-gateways'),
                'default' => 'no',
            ],
        ];
    }

    public function admin_options(): void
    {
        echo '<p><strong>' . ($this->ready() ? esc_html__('ZarinPal Sandbox', 'iran-payment-gateways')
            : esc_html__('Unavailable for payments', 'iran-payment-gateways')) . '</strong></p>';
        if ($this->provider->documentation !== null) {
            printf('<p><a href="%s">%s</a></p>', esc_url($this->provider->documentation), esc_html__('Provider documentation', 'iran-payment-gateways'));
        }
        parent::admin_options();
    }

    public function process_admin_options(): bool
    {
        if (!current_user_can('manage_woocommerce')) {
            return false;
        }
        // WooCommerce verifies the settings nonce before invoking this gateway hook.
        $this->init_settings();
        $input = [];
        $post = $this->get_post_data();
        foreach ($this->get_form_fields() as $key => $field) {
            $input[$key] = $this->get_field_value($key, $field, $post);
        }
        $this->settings = $this->cleanSettings($input, true);
        $this->applySettings();
        return update_option($this->get_option_key(), $this->settings, false);
    }

    public function filterRestSettings(array $settings): array
    {
        $this->settings = $this->cleanSettings($settings, false);
        $this->applySettings();
        return $this->settings;
    }

    public function generate_irpg_image_html($key, $data): string
    {
        $fieldKey = $this->get_field_key($key);
        $image = $this->logoUrl();
        $default = $this->defaultLogoUrl();
        return sprintf(
            '<tr valign="top"><th scope="row"><label for="%1$s">%2$s</label></th>'
            . '<td class="forminp"><fieldset data-irpg-media data-default="%3$s">'
            . '<img src="%4$s" alt="" width="44" height="28" data-irpg-preview style="object-fit:contain;vertical-align:middle"> '
            . '<input type="text" inputmode="numeric" pattern="[0-9]*" id="%1$s" name="%1$s" value="%5$s" aria-describedby="%1$s-help"> '
            . '<button type="button" class="button" data-irpg-select hidden>%6$s</button> '
            . '<button type="button" class="button" data-irpg-remove hidden>%7$s</button>'
            . '<p class="description" id="%1$s-help">%8$s</p><p data-irpg-status role="status"></p></fieldset></td></tr>',
            esc_attr($fieldKey),
            esc_html($data['title']),
            esc_url($default),
            esc_url($image),
            esc_attr((string) $this->get_option('logo_id', '0')),
            esc_html__('Choose image', 'iran-payment-gateways'),
            esc_html__('Use default logo', 'iran-payment-gateways'),
            esc_html__('Enter a local PNG, JPEG, or WebP attachment ID. Enter 0 to use the default.', 'iran-payment-gateways')
        );
    }

    public function validate_irpg_image_field($key, $value): string
    {
        return $this->cleanAttachmentId($value);
    }

    public function get_icon(): string
    {
        if ($this->get_option('hide_logo') === 'yes') {
            return '';
        }
        return sprintf(
            '<img src="%s" alt="%s" width="44" height="28" style="object-fit:contain">',
            esc_url($this->logoUrl()),
            esc_attr((string) $this->get_option('logo_alt'))
        );
    }

    protected function cleanSettings(array $input, bool $native): array
    {
        $default = [
            'enabled' => 'no', 'title' => '', 'description' => '', 'logo_id' => '0', 'logo_alt' => '', 'hide_logo' => 'no',
        ];
        if (($input['restore_appearance'] ?? null) === 'yes') {
            return $default;
        }
        return [
            'enabled' => 'no',
            'title' => mb_substr(sanitize_text_field($input['title'] ?? ''), 0, 120),
            'description' => mb_substr(sanitize_textarea_field($input['description'] ?? ''), 0, 800),
            'logo_id' => $this->cleanAttachmentId($input['logo_id'] ?? null),
            'logo_alt' => mb_substr(sanitize_text_field($input['logo_alt'] ?? ''), 0, 120),
            'hide_logo' => ($input['hide_logo'] ?? null) === 'yes' ? 'yes' : 'no',
        ];
    }

    private function cleanAttachmentId(mixed $value): string
    {
        $id = is_string($value) || is_int($value) ? (string) $value : '';
        if (!preg_match('/\A[1-9][0-9]{0,17}\z/D', $id)) {
            return '0';
        }
        return current_user_can('read_post', (int) $id) && $this->attachmentUrl((int) $id) !== null ? $id : '0';
    }

    private function attachmentUrl(int $id): ?string
    {
        if ($id < 1 || get_post_type($id) !== 'attachment' || !in_array(get_post_mime_type($id), self::LOGO_TYPES, true)) {
            return null;
        }
        $post = get_post($id);
        if (!$post || $post->post_status !== 'inherit' || $post->post_password !== '') {
            return null;
        }
        if ($post->post_parent) {
            $parent = get_post((int) $post->post_parent);
            if (!$parent || $parent->post_status !== 'publish' || $parent->post_password !== '' || !is_post_publicly_viewable($parent)) {
                return null;
            }
        }
        $url = wp_get_attachment_image_url($id, 'thumbnail');
        if (!$url || wp_parse_url($url, PHP_URL_HOST) !== wp_parse_url(home_url(), PHP_URL_HOST)
            || wp_parse_url($url, PHP_URL_PORT) !== wp_parse_url(home_url(), PHP_URL_PORT)
            || wp_parse_url($url, PHP_URL_SCHEME) !== wp_parse_url(home_url(), PHP_URL_SCHEME)) {
            return null;
        }
        return $url;
    }

    protected function logoUrl(): string
    {
        return $this->attachmentUrl((int) $this->get_option('logo_id', '0')) ?? $this->defaultLogoUrl();
    }

    private function defaultLogoUrl(): string
    {
        return plugins_url('assets/payment.png', $this->pluginFile);
    }

    protected function refreshPublicAppearance(): void
    {
        $title = $this->get_option('title');
        $description = $this->get_option('description');
        $this->title = $title === '' ? $this->method_title : $title;
        $this->description = $description === '' ? $this->defaultDescription() : $description;
    }

    private function defaultDescription(): string
    {
        return __('Pay online using the payment provider’s secure hosted page.', 'iran-payment-gateways');
    }
}
