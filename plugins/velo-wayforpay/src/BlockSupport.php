<?php

namespace Velo\WayForPay;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/** Shows the gateway in the block checkout. */
final class BlockSupport extends AbstractPaymentMethodType
{
    protected $name = Gateway::ID;

    public function initialize(): void
    {
        $this->settings = get_option('woocommerce_' . Gateway::ID . '_settings', []);
    }

    public function is_active(): bool
    {
        return (new Gateway())->is_available();
    }

    /** @return list<string> */
    public function get_payment_method_script_handles(): array
    {
        $file = dirname(VELO_WAYFORPAY_FILE) . '/assets/checkout.js';
        wp_register_script('velo-wayforpay', plugins_url('assets/checkout.js', VELO_WAYFORPAY_FILE), ['wc-blocks-registry', 'wc-settings', 'wp-element'], (string) filemtime($file), true);

        return ['velo-wayforpay'];
    }

    /** @return array<string,mixed> */
    public function get_payment_method_data(): array
    {
        $gateway = new Gateway();

        return ['title' => $gateway->title, 'description' => $gateway->description, 'supports' => $gateway->supports];
    }
}
