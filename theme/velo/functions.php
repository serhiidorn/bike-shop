<?php

defined('ABSPATH') || exit;

require __DIR__ . '/inc/product.php';
require __DIR__ . '/inc/checkout.php';

add_action('after_setup_theme', static function (): void {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'style', 'script']);
    add_theme_support('woocommerce', ['thumbnail_image_width' => 720, 'single_image_width' => 1600]);
    register_nav_menus(['main' => 'Головне меню', 'footer' => 'Підвал']);
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('wp_head', 'wp_generator');
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wp_shortlink_wp_head');
});

add_action('wp_enqueue_scripts', static function (): void {
    $file = static fn (string $path): array => [get_theme_file_uri($path), (string) filemtime(get_theme_file_path($path))];
    [$url, $version] = $file('style.css');
    wp_enqueue_style('velo', $url, [], $version);
    [$url, $version] = $file('assets/site.js');
    wp_enqueue_script('velo', $url, [], $version, ['strategy' => 'defer', 'in_footer' => true]);
    if (is_cart() || is_checkout() || is_account_page()) {
        [$url, $version] = $file('assets/checkout.css');
        wp_enqueue_style('velo-checkout', $url, ['velo'], $version);
    } else {
        // The catalog and product pages are drawn by the theme: no jQuery and no stock WooCommerce scripts.
        foreach (['wc-add-to-cart', 'woocommerce', 'wc-cart-fragments', 'wc-single-product', 'wc-add-to-cart-variation'] as $script) {
            wp_dequeue_script($script);
        }
        wp_dequeue_style('wc-blocks-style');
    }
}, 99);
add_filter('woocommerce_enqueue_styles', static fn (array $styles): array => is_account_page() ? $styles : []);

add_action('wp_head', static function (): void {
    foreach (['sofia-sans-cyrillic', 'sofia-sans-extra-condensed-cyrillic'] as $font) {
        printf("<link rel=\"preload\" as=\"font\" type=\"font/woff2\" href=\"%s\" crossorigin>\n", esc_url(get_theme_file_uri("assets/fonts/$font.woff2")));
    }
    if (!has_site_icon()) {
        printf("<link rel=\"icon\" type=\"image/svg+xml\" href=\"%s\">\n", esc_url(get_theme_file_uri('assets/icon.svg')));
    }
    $description = match (true) {
        is_front_page() => get_bloginfo('description'),
        is_product() => wp_strip_all_tags((string) wc_get_product(get_queried_object_id())?->get_short_description()),
        is_product_taxonomy() => wp_strip_all_tags(term_description()) ?: single_term_title('', false) . ': оберіть колір і розмір, додайте опції й одразу побачте ціну. Доставка по всій Україні.',
        is_shop() => 'Велосипеди, шоломи, одяг та аксесуари. Оберіть колір і розмір, додайте опції й одразу побачте ціну.',
        is_singular() => get_the_excerpt(),
        default => '',
    };
    if ($description) {
        printf("<meta name=\"description\" content=\"%s\">\n", esc_attr(wp_trim_words($description, 30, '')));
    }
}, 1);

// Filtered catalog pages repeat the same products: they are not for search engines.
add_filter('wp_robots', static function (array $robots): array {
    $filters = array_filter(array_keys($_GET), static fn (string|int $key): bool => preg_match('/^(filter_|min_price|max_price|orderby|stock)/', (string) $key) === 1);

    return $filters ? ['noindex' => true, 'follow' => true] : $robots;
});

add_filter('body_class', static fn (array $classes): array => is_product() ? [...$classes, 'has-stage'] : $classes);
add_filter('loop_shop_per_page', static fn (): int => 27);
add_filter('woocommerce_show_page_title', '__return_false');
add_filter('woocommerce_product_single_add_to_cart_text', static fn (): string => 'До кошика');
// The spoken name of a button starts with its visible text.
add_filter('woocommerce_product_add_to_cart_description', static fn (string $text, WC_Product $product): string => $product->add_to_cart_text() . ': ' . $product->get_name(), 10, 2);
add_filter('woocommerce_sale_flash', '__return_empty_string');

// "Only in stock" filter of the catalog.
add_action('woocommerce_product_query', static function (WP_Query $query): void {
    if (($_GET['stock'] ?? '') === '1') {
        $query->set('meta_query', [...(array) $query->get('meta_query'), ['key' => '_stock_status', 'value' => 'instock']]);
    }
});

/** Inline style with the two page colours, or an empty string. */
function velo_colors(string $frame, string $field): string
{
    return sprintf('--frame:%s;--field:%s', sanitize_hex_color($frame) ?: '#17130f', sanitize_hex_color($field) ?: '#e4e0d8');
}
