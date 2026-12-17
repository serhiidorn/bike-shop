<?php
/**
 * Plugin Name: Velo: WayForPay
 * Description: WayForPay payments for WooCommerce: redirect to the payment page, signed replies, block checkout.
 * Version: 1.0.0
 * Requires at least: 7.0
 * Requires PHP: 8.3
 * Requires Plugins: woocommerce
 * Text Domain: velo-wayforpay
 */

defined('ABSPATH') || exit;

define('VELO_WAYFORPAY_FILE', __FILE__);

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Velo\\WayForPay\\')) {
        $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen('Velo\\WayForPay\\'))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

add_action('before_woocommerce_init', static function (): void {
    foreach (['custom_order_tables', 'cart_checkout_blocks'] as $feature) {
        Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility($feature, __FILE__);
    }
});

add_filter('woocommerce_payment_gateways', static fn (array $list): array => [...$list, Velo\WayForPay\Gateway::class]);
add_action('woocommerce_blocks_payment_method_type_registration', static function ($registry): void {
    $registry->register(new Velo\WayForPay\BlockSupport());
});
// Replies must be accepted even when no page has created the gateway object.
add_action('woocommerce_api_velo_wayforpay', static fn () => (new Velo\WayForPay\Gateway())->reply());
