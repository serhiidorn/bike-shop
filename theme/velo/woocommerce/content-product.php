<?php
/** Catalog card. Overrides content-product.php @version 9.4.0 */
defined('ABSPATH') || exit;

global $product;
if (!$product instanceof WC_Product || !$product->is_visible()) {
    return;
}
// With a colour filter the card shows the product in that colour.
$asked = array_filter(explode(',', sanitize_text_field((string) wp_unslash($_GET['filter_color'] ?? ''))));
$data = $product instanceof WC_Product_Variable ? velo_variations($product) : ['colors' => [], 'color' => ''];
$color = current(array_intersect($asked, array_keys($data['colors']))) ?: $data['color'];
$look = velo_look($product, (string) $color);
$href = $color && count($data['colors']) > 1 ? add_query_arg('attribute_pa_color', $color, $product->get_permalink()) : $product->get_permalink();
$from = $product instanceof WC_Product_Variable && $product->get_variation_price('min') !== $product->get_variation_price('max');
?>
<li class="card" data-switch style="<?= esc_attr(velo_colors($look['frame'], $look['field'])) ?>">
    <a class="card-link" data-link href="<?= esc_url($href) ?>">
        <span class="ph"><?= wp_get_attachment_image($look['image'], 'woocommerce_thumbnail', false, ['data-bike' => '', 'alt' => '']) ?></span>
        <span class="card-name"><b><?= esc_html($product->get_name()) ?></b><small><?= esc_html(velo_kind($product)) ?></small></span>
    </a>
    <div class="card-side">
    <?php if (count($data['colors']) > 1): ?>
        <div class="dots" role="group" aria-label="Кольори: <?= esc_attr($product->get_name()) ?>">
        <?php foreach ($data['colors'] as $slug => $item): ?>
            <button type="button" aria-pressed="<?= $slug === $color ? 'true' : 'false' ?>" aria-label="<?= esc_attr($item['name']) ?>" style="--c:<?= esc_attr($item['hex']) ?>" data-ink="<?= esc_attr($item['ink']) ?>" data-field="<?= esc_attr($item['field']) ?>"
                data-src="<?= esc_url((string) wp_get_attachment_image_url($item['image'], 'woocommerce_thumbnail')) ?>" data-href="<?= esc_url(add_query_arg('attribute_pa_color', $slug, $product->get_permalink())) ?>"></button>
        <?php endforeach ?>
        </div>
    <?php endif ?>
        <strong><?= $product->is_in_stock() ? ($from ? 'від ' : '') . wp_kses_post(wc_price((float) ($product instanceof WC_Product_Variable ? $product->get_variation_price('min', true) : wc_get_price_to_display($product)))) : 'Немає в наявності' ?></strong>
    </div>
</li>
