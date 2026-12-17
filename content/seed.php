<?php

/**
 * Fills the shop: settings, catalog, option groups, pages, delivery and payment. Run with: bin/app fresh
 * Products, option groups and orders are created anew; pictures are imported once and reused.
 */

use Velo\Options\Colors;
use Velo\Options\Groups;

defined('WP_CLI') || exit;

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$catalog = require __DIR__ . '/catalog.php';
wp_set_current_user(1);
global $wpdb;
if (!$wpdb->get_var("SELECT GET_LOCK('velo_seed', 300)")) {
    WP_CLI::error('Another refill is still running.');
}

/* Settings */
foreach ([
    'blogname' => $catalog['name'], 'blogdescription' => 'Рама, розмір, сідло, покришки й навіть напис. Зберіть велосипед, який не сплутати із сусідським.',
    'woocommerce_coming_soon' => 'no', 'woocommerce_currency' => 'UAH', 'woocommerce_currency_pos' => 'right_space', 'woocommerce_price_thousand_sep' => "\u{202f}",
    'woocommerce_price_decimal_sep' => ',', 'woocommerce_price_num_decimals' => '0', 'woocommerce_default_country' => 'UA:UA30', 'woocommerce_allowed_countries' => 'specific',
    'woocommerce_specific_allowed_countries' => ['UA'], 'woocommerce_ship_to_countries' => '', 'woocommerce_store_address' => 'вул. Прикладна, 1', 'woocommerce_store_city' => 'Київ',
    'woocommerce_store_postcode' => '01001', 'woocommerce_calc_taxes' => 'no', 'woocommerce_enable_guest_checkout' => 'yes', 'woocommerce_checkout_phone_field' => 'required',
    'woocommerce_checkout_company_field' => 'hidden', 'woocommerce_checkout_address_2_field' => 'hidden', 'woocommerce_enable_reviews' => 'no', 'woocommerce_hold_stock_minutes' => '60',
    'woocommerce_notify_low_stock_amount' => '1', 'woocommerce_email_from_name' => $catalog['name'], 'woocommerce_email_from_address' => 'shop@example.com', 'woocommerce_email_base_color' => '#8e2437',
    'woocommerce_email_background_color' => '#f4f1ea', 'woocommerce_email_footer_text' => $catalog['name'] . ', shop@example.com', 'woocommerce_custom_orders_table_enabled' => 'yes',
    'woocommerce_allow_tracking' => 'no', 'woocommerce_show_marketplace_suggestions' => 'no', 'woocommerce_onboarding_profile' => ['skipped' => true], 'woocommerce_task_list_hidden' => 'yes',
    'woocommerce_permalinks' => ['product_base' => '/tovar', 'category_base' => 'katehoriia', 'tag_base' => 'mitka', 'attribute_base' => '', 'use_verbose_page_rules' => false],
    'woocommerce_thumbnail_cropping' => 'uncropped', 'default_comment_status' => 'closed', 'default_ping_status' => 'closed',
] as $name => $value) {
    update_option($name, $value);
}

/* Clean up */
foreach (wc_get_orders(['limit' => -1, 'return' => 'ids', 'type' => ['shop_order', 'shop_order_refund'], 'status' => 'any']) as $id) {
    wc_get_order($id)?->delete(true);
}
foreach (get_posts(['post_type' => ['product', 'product_variation', Groups::TYPE], 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids']) as $id) {
    wp_delete_post($id, true);
}
// An interrupted refill leaves rows without products, and their SKUs would be taken as duplicates.
$wpdb->query("DELETE m FROM $wpdb->postmeta m LEFT JOIN $wpdb->posts p ON p.ID = m.post_id WHERE p.ID IS NULL");
$wpdb->query("DELETE l FROM {$wpdb->prefix}wc_product_meta_lookup l LEFT JOIN $wpdb->posts p ON p.ID = l.product_id WHERE p.ID IS NULL");
wp_cache_flush();

/* Pictures */
$keys = array_map(static fn (string $f): string => basename($f, '.webp') . ':' . md5_file($f), glob(__DIR__ . '/images/*.webp') ?: []);
foreach (get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_velo_source']) as $id) {
    if (!in_array(get_post_meta($id, '_velo_source', true), $keys, true)) {
        wp_delete_attachment($id, true);
    }
}
$picture = static function (string $name, string $alt = ''): int {
    static $done = [];
    $file = __DIR__ . "/images/$name.webp";
    if (!is_file($file)) {
        WP_CLI::warning("No picture: $name.webp");

        return 0;
    }
    $key = $name . ':' . md5_file($file);
    if (isset($done[$key])) {
        return $done[$key];
    }
    $found = get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_velo_source', 'meta_value' => $key]);
    if (!$found) {
        $copy = wp_tempnam($name);
        copy($file, $copy);
        $id = media_handle_sideload(['name' => "$name.webp", 'tmp_name' => $copy], 0);
        if (is_wp_error($id)) {
            WP_CLI::error("$name: " . $id->get_error_message());
        }
        update_post_meta($id, '_velo_source', $key);
        $found = [$id];
    }
    if ($alt) {
        update_post_meta($found[0], '_wp_attachment_image_alt', $alt);
    }

    return $done[$key] = (int) $found[0];
};

/* Attributes, categories, shipping class */
foreach (['color' => 'Колір', 'size' => 'Розмір'] as $slug => $label) {
    if (!wc_attribute_taxonomy_id_by_name($slug)) {
        wc_create_attribute(['name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order']);
    }
    if (!taxonomy_exists("pa_$slug")) {
        register_taxonomy("pa_$slug", ['product', 'product_variation']);
    }
}
$term = static function (string $taxonomy, string $slug, string $name, int $order, array $args = []): int {
    $now = get_term_by('slug', $slug, $taxonomy);
    $args += ['name' => $name, 'slug' => $slug];
    $result = $now ? wp_update_term($now->term_id, $taxonomy, $args) : wp_insert_term($name, $taxonomy, $args);
    if (is_wp_error($result)) {
        WP_CLI::error("$taxonomy $slug: " . $result->get_error_message());
    }
    update_term_meta($result['term_id'], 'order', $order);

    return (int) $result['term_id'];
};
$order = 0;
foreach ($catalog['colors'] as $slug => [$name, $hex, $field]) {
    $id = $term('pa_color', $slug, $name, ++$order);
    update_term_meta($id, 'velo_hex', $hex);
    update_term_meta($id, 'velo_field', $field);
}
foreach ($catalog['sizes'] as $slug => [$name, $hint]) {
    $term('pa_size', $slug, $name, ++$order, ['description' => $hint]);
}
$categories = [];
foreach ($catalog['categories'] as $slug => [$name, $children]) {
    $categories[$slug] = $term('product_cat', $slug, $name, ++$order);
    foreach ($children as $child => $childName) {
        $categories[$child] = $term('product_cat', $child, $childName, ++$order, ['parent' => $categories[$slug]]);
    }
}
$bikeClass = $term('product_shipping_class', 'bike', 'Велосипед у коробці', 1);
$bikeCategories = array_keys($catalog['categories']['velosypedy'][1]);

/* Products */
$attribute = static function (string $name, array $options, bool $variation, int $position): WC_Product_Attribute {
    $item = new WC_Product_Attribute();
    $item->set_id(str_starts_with($name, 'pa_') ? wc_attribute_taxonomy_id_by_name($name) : 0);
    $item->set_name($name);
    $item->set_options($options);
    $item->set_position($position);
    $item->set_visible(true);
    $item->set_variation($variation);

    return $item;
};
$ids = $cross = [];
foreach ($catalog['products'] as $position => [$slug, $name, $category, $price, $look, $sizes, $out, $short, $long, $specs, $more]) {
    $variable = is_array($look);
    $product = $variable ? new WC_Product_Variable() : new WC_Product_Simple();
    $sku = 'RV-' . str_pad((string) ($position + 1), 2, '0', STR_PAD_LEFT);
    $product->set_props(['name' => $name, 'slug' => $slug, 'status' => 'publish', 'short_description' => $short, 'description' => $long, 'category_ids' => [$categories[$category]], 'menu_order' => $position + 1, 'sku' => $sku, 'featured' => !empty($more['featured']), 'reviews_allowed' => false]);
    if (in_array($category, $bikeCategories, true)) {
        $product->set_shipping_class_id($bikeClass);
    }
    $attributes = [];
    if ($variable) {
        $attributes[] = $attribute('pa_color', array_map(static fn (string $c): int => get_term_by('slug', $c, 'pa_color')->term_id, array_keys($look)), true, 0);
        if ($sizes) {
            $attributes[] = $attribute('pa_size', array_map(static fn (string $s): int => get_term_by('slug', $s, 'pa_size')->term_id, $sizes), true, 1);
        }
        $product->set_default_attributes(['pa_color' => (string) array_key_first($look)] + ($sizes ? ['pa_size' => $sizes[min(1, count($sizes) - 1)]] : []));
        $product->set_image_id($picture(reset($look), $name));
    } else {
        $product->set_image_id($picture($look, $name));
        $product->set_regular_price((string) $price);
        $product->set_manage_stock(true);
        $product->set_stock_quantity($out);
        $product->update_meta_data(Colors::PRODUCT_FIELD, $sizes); // for a simple product this column holds the background
    }
    foreach ($specs as $label => $value) {
        $attributes[] = $attribute($label, [(string) $value], false, count($attributes));
    }
    $product->set_attributes($attributes);
    $ids[$slug] = $product->save();
    $cross[$slug] = $more['cross'] ?? [];
    if ($variable) {
        $n = 0;
        foreach ($look as $color => $image) {
            foreach ($sizes ?: [''] as $size) {
                $variation = new WC_Product_Variation();
                $variation->set_parent_id($ids[$slug]);
                $variation->set_attributes(['pa_color' => $color] + ($size ? ['pa_size' => $size] : []));
                $variation->set_regular_price((string) $price);
                $variation->set_sku("$sku-" . strtoupper($color . ($size ? "-$size" : '')));
                $variation->set_manage_stock(true);
                $variation->set_stock_quantity(in_array($size ? "$color/$size" : $color, $out, true) ? 0 : 2 + (crc32("$slug$color$size") % 7));
                $variation->set_image_id($picture($image, $name . ', ' . mb_strtolower($catalog['colors'][$color][0])));
                $variation->set_menu_order(++$n);
                $variation->save();
            }
        }
        WC_Product_Variable::sync($ids[$slug]);
    }
}
foreach ($cross as $slug => $slugs) {
    $product = wc_get_product($ids[$slug]);
    $same = $slugs ?: array_slice(array_diff(array_keys($ids), [$slug, 'mandrivnyk']), crc32($slug) % 12, 4);
    $product->set_cross_sell_ids(array_map(static fn (string $s): int => $ids[$s], $same));
    $product->save();
}

/* Option groups */
foreach ($catalog['options'] as $n => [$title, $products, $cats, $fields]) {
    foreach ($fields as &$field) {
        if (isset($field['layer'])) {
            $field['layer'] = $picture($field['layer']);
        }
        foreach ($field['choices'] ?? [] as $i => $choice) {
            $field['choices'][$i]['layer'] = isset($choice['layer']) ? $picture($choice['layer']) : 0;
        }
    }
    unset($field);
    $group = wp_insert_post(['post_type' => Groups::TYPE, 'post_status' => 'publish', 'post_title' => $title, 'menu_order' => $n]);
    Groups::save($group, $fields, array_map(static fn (string $s): int => $ids[$s], $products), array_map(static fn (string $s): int => $categories[$s], $cats));
}

/* Delivery */
foreach (WC_Shipping_Zones::get_zones() as $zone) {
    WC_Shipping_Zones::delete_zone($zone['id']);
}
$zone = new WC_Shipping_Zone();
$zone->set_zone_name('Україна');
$zone->add_location('UA', 'country');
$zone->save();
foreach ([['flat_rate', ['title' => 'У відділення', 'cost' => '110', "class_cost_$bikeClass" => '490', 'type' => 'order']], ['flat_rate', ['title' => 'Кур’єром до дверей', 'cost' => '170', "class_cost_$bikeClass" => '690', 'type' => 'order']], ['local_pickup', ['title' => 'Самовивіз з магазину', 'cost' => '0']]] as [$method, $settings]) {
    $instance = $zone->add_shipping_method($method);
    update_option("woocommerce_{$method}_{$instance}_settings", $settings + ['tax_status' => 'none']);
}

/* Payment */
update_option('woocommerce_cod_settings', ['enabled' => 'yes', 'title' => 'При отриманні', 'description' => 'Оплата у відділенні або кур’єру.', 'instructions' => '', 'enable_for_methods' => [], 'enable_for_virtual' => 'yes']);
update_option('woocommerce_bacs_settings', ['enabled' => 'yes', 'title' => 'Переказ на рахунок', 'description' => 'Надішлемо рахунок після підтвердження замовлення.', 'instructions' => 'Рахунок надійде на вашу пошту.', 'account_details' => '']);
update_option('woocommerce_velo_wayforpay_settings', ['enabled' => 'yes', 'title' => 'Карткою онлайн, WayForPay', 'description' => 'Після підтвердження відкриється захищена сторінка оплати.']);
update_option('woocommerce_gateway_order', ['velo_wayforpay' => 0, 'cod' => 1, 'bacs' => 2]);

/* Pages and menus */
WC_Install::create_pages();
foreach (['shop' => ['Каталог', 'katalog'], 'cart' => ['Кошик', 'koshyk'], 'checkout' => ['Оформлення', 'oformlennia'], 'myaccount' => ['Мій кабінет', 'kabinet']] as $key => [$title, $slug]) {
    wp_update_post(['ID' => wc_get_page_id($key), 'post_title' => $title, 'post_name' => $slug]);
}
$page = static function (string $slug, string $title, string $content): int {
    $now = get_page_by_path($slug);

    return wp_insert_post(['ID' => $now->ID ?? 0, 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => $content]);
};
$home = $page('holovna', 'Головна', '');
$delivery = $page('dostavka-i-oplata', 'Доставка й оплата', <<<'HTML'
<!-- wp:paragraph --><p>Вартість доставки видно в кошику ще до оформлення. Велосипеди їдуть у коробці, тому їхня доставка дорожча.</p><!-- /wp:paragraph -->
<!-- wp:table --><figure class="wp-block-table"><table><thead><tr><th>Спосіб</th><th>Одяг та аксесуари</th><th>Велосипед</th></tr></thead><tbody><tr><td>У відділення</td><td>110 ₴</td><td>600 ₴</td></tr><tr><td>Кур’єром до дверей</td><td>170 ₴</td><td>860 ₴</td></tr><tr><td>Самовивіз з магазину</td><td>безкоштовно</td><td>безкоштовно</td></tr></tbody></table></figure><!-- /wp:table -->
<!-- wp:heading --><h2 class="wp-block-heading">Оплата</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Карткою онлайн через WayForPay, при отриманні або переказом на рахунок.</p><!-- /wp:paragraph -->
<!-- wp:heading --><h2 class="wp-block-heading">Велосипед із написом</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Напис на рамі робимо під замовлення, це додає два робочі дні.</p><!-- /wp:paragraph -->
HTML);
$contacts = $page('kontakty', 'Контакти', '<!-- wp:paragraph --><p>Пишіть на <a href="mailto:shop@example.com">shop@example.com</a>. Магазин: Київ, вул. Прикладна, 1, щодня з 10:00 до 19:00.</p><!-- /wp:paragraph -->');
update_option('show_on_front', 'page');
update_option('page_on_front', $home);
foreach (get_posts(['post_type' => ['page', 'post'], 'numberposts' => -1, 'post_status' => 'any', 'post_name__in' => ['sample-page', 'zrazok-storinky', 'hello-world', 'pryvit-svite', 'privacy-policy', 'refund_returns']]) as $extra) {
    wp_delete_post($extra->ID, true);
}
$link = static fn (string $slug): string => (string) get_term_link($categories[$slug], 'product_cat');
$menus = [
    'main' => [['Велосипеди', $link('velosypedy')], ['Одяг і шоломи', $link('odiah-i-sholomy')], ['Аксесуари', $link('aksesuary')], ['Доставка й оплата', get_permalink($delivery)]],
    'footer' => [['Каталог', wc_get_page_permalink('shop')], ['Доставка й оплата', get_permalink($delivery)], ['Контакти', get_permalink($contacts)]],
];
$places = [];
foreach ($menus as $place => $items) {
    wp_delete_nav_menu("velo-$place");
    $menu = wp_create_nav_menu("velo-$place");
    foreach ($items as [$title, $url]) {
        wp_update_nav_menu_item($menu, 0, ['menu-item-title' => $title, 'menu-item-url' => $url, 'menu-item-status' => 'publish']);
    }
    $places[$place] = $menu;
}
set_theme_mod('nav_menu_locations', $places);
wc_delete_product_transients();
WC_Cache_Helper::get_transient_version('shipping', true);
flush_rewrite_rules();
WP_CLI::success(sprintf('%d products, %d option groups.', count($ids), count($catalog['options'])));
