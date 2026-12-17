<?php
/**
 * Plugin Name: Velo: Product Options
 * Description: Option groups for WooCommerce products: choices, switches, quantities and engraving that change the price.
 * Version: 1.0.0
 * Requires at least: 7.0
 * Requires PHP: 8.3
 * Requires Plugins: woocommerce
 * Text Domain: velo-options
 */

defined('ABSPATH') || exit;

define('VELO_OPTIONS_FILE', __FILE__);

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Velo\\Options\\')) {
        $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen('Velo\\Options\\'))) . '.php';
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

add_action('woocommerce_loaded', [Velo\Options\Plugin::class, 'boot']);
