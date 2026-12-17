<?php

namespace Velo\Options;

/** Option fields on the product page, inside the add-to-cart form. They work without JavaScript too. */
final class ProductForm
{
    public static function boot(): void
    {
        add_action('woocommerce_before_add_to_cart_button', self::render(...), 5);
        add_action('wp_enqueue_scripts', static function (): void {
            [$url, $version] = Plugin::asset('form.js');
            wp_register_script_module('velo-options', $url, [['id' => 'velo-price']], $version);
            [$url, $version] = Plugin::asset('price.js');
            wp_register_script_module('velo-price', $url, [], $version);
        });
    }

    private static function render(): void
    {
        global $product;
        $set = Groups::forProduct($product->get_id());
        if (!$set) {
            return;
        }
        wp_enqueue_script_module('velo-options');
        // phpcs:ignore WordPress.Security.NonceVerification -- only refills the form after an error
        $now = isset($_POST['velo']) && is_array($_POST['velo']) ? array_filter(wp_unslash($_POST['velo']), 'is_string') : [];
        $fields = $set->fields;
        foreach ($fields as &$field) {
            if (!empty($field['layer'])) {
                $field['layerUrl'] = (string) wp_get_attachment_image_url($field['layer'], 'full');
            }
            foreach ($field['choices'] ?? [] as $i => $choice) {
                $field['choices'][$i]['layerUrl'] = $choice['layer'] ? (string) wp_get_attachment_image_url($choice['layer'], 'full') : '';
            }
        }
        unset($field);
        $base = Plugin::kopecks($product->get_price());
        require dirname(__DIR__) . '/views/form.php';
    }
}
