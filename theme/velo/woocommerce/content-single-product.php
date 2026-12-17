<?php
/** Product page. Overrides content-single-product.php @version 3.6.0 */
defined('ABSPATH') || exit;

global $product;
$look = velo_look($product);
$category = wc_get_product_terms($product->get_id(), 'product_cat', ['orderby' => 'parent', 'order' => 'DESC'])[0] ?? null;
$related = wc_get_products(['include' => $product->get_cross_sell_ids() ?: [0], 'orderby' => 'include', 'limit' => 4, 'status' => 'publish']);
woocommerce_output_all_notices();
?>
<article id="product-<?php the_ID() ?>" class="pd">
    <div class="stage"><div class="stage-in">
        <div class="stage-photo"><?= wp_get_attachment_image($look['image'], 'full', false, ['data-stage' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width:900px) 80vw, 58vw', 'alt' => $product->get_name()]) ?><div class="layers" aria-hidden="true"></div></div>
        <p class="plate" aria-hidden="true" hidden></p>
    </div></div>
    <div class="buy">
        <?php if ($category): ?><p class="crumb"><a href="<?= esc_url(wc_get_page_permalink('shop')) ?>">Каталог</a> / <a href="<?= esc_url((string) get_term_link($category)) ?>"><?= esc_html($category->name) ?></a></p><?php endif ?>
        <h1><?php the_title() ?></h1>
        <div class="desc"><?= wp_kses_post(wpautop($product->get_short_description())) ?></div>
        <?php if (!$product instanceof WC_Product_Variable): ?><p class="one-price"><?= wp_kses_post($product->get_price_html()) ?></p><?php endif ?>
        <?php woocommerce_template_single_add_to_cart() ?>
        <?php if ($product->get_description() || $product->has_attributes()): ?>
        <div class="more">
            <?php if ($product->get_description()): ?><details open><summary>Докладніше</summary><?= wp_kses_post(wpautop($product->get_description())) ?></details><?php endif ?>
            <?php $specs = array_filter($product->get_attributes(), static fn (WC_Product_Attribute $a): bool => $a->get_visible() && !$a->get_variation());
            if ($specs): ?><details open><summary>Характеристики</summary><dl class="specs"><?php foreach ($specs as $spec): ?><div><dt><?= esc_html(wc_attribute_label($spec->get_name())) ?></dt><dd><?= esc_html($product->get_attribute($spec->get_name())) ?></dd></div><?php endforeach ?></dl></details><?php endif ?>
        </div>
        <?php endif ?>
    </div>
</article>
<?php if ($related): ?>
<section class="shelf"><div class="shelf-head"><h2>Разом зручніше</h2></div><ul class="grid">
<?php foreach ($related as $item) {
    $GLOBALS['post'] = get_post($item->get_id());
    setup_postdata($GLOBALS['post']);
    wc_get_template_part('content', 'product');
}
wp_reset_postdata(); ?>
</ul></section>
<?php endif;
WC()->structured_data->generate_product_data();
