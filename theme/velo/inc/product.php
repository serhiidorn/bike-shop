<?php

use Velo\Options\Colors;

defined('ABSPATH') || exit;

/**
 * Everything the page needs to know about the variations, with no extra requests from the browser.
 *
 * @return array{colors: array<string,array<string,mixed>>, sizes: array<string,array<string,mixed>>, variations: list<array<string,mixed>>, color: string, size: string}
 */
function velo_variations(WC_Product_Variable $product): array
{
    static $cache = [];
    if (isset($cache[$product->get_id()])) {
        return $cache[$product->get_id()];
    }
    $terms = static function (string $taxonomy) use ($product): array {
        $attribute = $product->get_attributes()[$taxonomy] ?? null;
        $list = $attribute && $attribute->get_variation() ? wc_get_product_terms($product->get_id(), $taxonomy, ['fields' => 'all']) : [];

        return array_combine(array_column($list, 'slug'), $list);
    };
    $colors = array_map(static fn (WP_Term $t): array => ['name' => $t->name, 'image' => 0] + Colors::of($t->term_id), $terms('pa_color'));
    $sizes = array_map(static fn (WP_Term $t): array => ['name' => $t->name, 'fit' => $t->description, 'stock' => false], $terms('pa_size'));
    $variations = [];
    foreach ($product->get_available_variations('objects') as $variation) {
        $attributes = $variation->get_attributes();
        $color = $attributes['pa_color'] ?? '';
        $size = $attributes['pa_size'] ?? '';
        $stock = $variation->is_in_stock();
        if (isset($colors[$color])) {
            $colors[$color]['image'] = $colors[$color]['image'] ?: $variation->get_image_id();
            $colors[$color]['stock'] = ($colors[$color]['stock'] ?? false) || $stock;
        }
        if (isset($sizes[$size])) {
            $sizes[$size]['stock'] = $sizes[$size]['stock'] || $stock;
        }
        $variations[] = [
            'id' => $variation->get_id(), 'color' => $color, 'size' => $size, 'sku' => $variation->get_sku(), 'stock' => $stock,
            'left' => $variation->managing_stock() ? $variation->get_stock_quantity() : null, 'price' => (int) round((float) $variation->get_price() * 100),
        ];
    }
    // The customer's choice from the form or the link, then the default, then the first in stock.
    $default = $product->get_default_attributes();
    $pick = static function (array $items, string $taxonomy) use ($default): string {
        $asked = sanitize_title((string) wp_unslash($_REQUEST["attribute_$taxonomy"] ?? ''));
        foreach ([$asked, $default[$taxonomy] ?? ''] as $slug) {
            if (isset($items[$slug])) {
                return $slug;
            }
        }

        return (string) (array_key_first(array_filter($items, static fn (array $i): bool => !empty($i['stock']))) ?? array_key_first($items));
    };

    return $cache[$product->get_id()] = ['colors' => $colors, 'sizes' => $sizes, 'variations' => $variations, 'color' => $pick($colors, 'pa_color'), 'size' => $pick($sizes, 'pa_size')];
}

/** @return array{image: int, frame: string, field: string} how a product looks before anything is chosen */
function velo_look(WC_Product $product, string $color = ''): array
{
    if ($product instanceof WC_Product_Variable) {
        $data = velo_variations($product);
        $now = $data['colors'][$color] ?? $data['colors'][$data['color']] ?? null;
        if ($now) {
            return ['image' => (int) ($now['image'] ?: $product->get_image_id()), 'frame' => $now['ink'], 'field' => $now['field']];
        }
    }

    return ['image' => (int) $product->get_image_id(), 'frame' => '#17130f', 'field' => sanitize_hex_color((string) $product->get_meta(Colors::PRODUCT_FIELD)) ?: '#e4e0d8'];
}

function velo_kind(WC_Product $product): string
{
    $terms = wc_get_product_terms($product->get_id(), 'product_cat', ['orderby' => 'parent', 'order' => 'DESC']);

    return $terms ? $terms[0]->name : '';
}

/** The bike of the first screen: the first featured product. */
function velo_hero(): ?WC_Product_Variable
{
    static $hero = false;
    if ($hero === false) {
        $hero = wc_get_products(['featured' => true, 'type' => 'variable', 'limit' => 1, 'orderby' => 'menu_order', 'order' => 'ASC', 'status' => 'publish'])[0] ?? null;
    }

    return $hero;
}

function velo_page_colors(): string
{
    $product = is_product() ? wc_get_product(get_queried_object_id()) : velo_hero();
    if (!$product) {
        return '';
    }
    $look = velo_look($product);

    return velo_colors($look['frame'], $look['field']);
}

// Without JavaScript the form has no variation id: find it by the chosen colour and size before WooCommerce handles the form.
add_action('wp_loaded', static function (): void {
    // phpcs:disable WordPress.Security.NonceVerification -- a public add-to-cart form
    $product = isset($_POST['add-to-cart']) && empty($_POST['variation_id']) ? wc_get_product(absint($_POST['add-to-cart'])) : null;
    if (!$product instanceof WC_Product_Variable) {
        return;
    }
    $chosen = [];
    foreach (array_keys($product->get_variation_attributes()) as $name) {
        $key = 'attribute_' . sanitize_title($name);
        $chosen[$key] = wc_clean(wp_unslash($_POST[$key] ?? ''));
    }
    $id = WC_Data_Store::load('product')->find_matching_product_variation($product, $chosen);
    if ($id) {
        $_POST['variation_id'] = $_REQUEST['variation_id'] = $id;
    }
    // phpcs:enable
}, 15);
