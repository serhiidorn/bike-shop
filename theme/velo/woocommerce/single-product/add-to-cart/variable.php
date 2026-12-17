<?php
/** Colour and size as radio buttons. Overrides variable.php @version 9.6.0 */
defined('ABSPATH') || exit;

global $product;
$data = velo_variations($product);
$images = array_map(static fn (array $c): array => [
    'ink' => $c['ink'], 'field' => $c['field'], 'src' => (string) wp_get_attachment_image_url($c['image'], 'full'), 'srcset' => (string) wp_get_attachment_image_srcset($c['image'], 'full'),
], $data['colors']);
if (!$data['variations']) {
    echo '<p class="stock">Зараз немає в наявності.</p>';

    return;
}
$json = wp_json_encode(['variations' => $data['variations'], 'colors' => $images, 'name' => $product->get_name()]);
?>
<form class="cart-form" method="post" enctype="multipart/form-data" action="<?= esc_url($product->get_permalink()) ?>" data-variations="<?= esc_attr((string) $json) ?>">
    <?php if ($data['colors']): ?>
    <fieldset class="v-colors"><legend>Колір: <span data-color-name><?= esc_html($data['colors'][$data['color']]['name']) ?></span></legend><div>
        <?php foreach ($data['colors'] as $slug => $color): ?>
        <label title="<?= esc_attr($color['name']) ?>"><input type="radio" name="attribute_pa_color" value="<?= esc_attr((string) $slug) ?>" data-name="<?= esc_attr($color['name']) ?>" <?php checked($slug, $data['color']) ?>><i style="--c:<?= esc_attr($color['hex']) ?>"></i><span class="vh"><?= esc_html($color['name']) ?></span></label>
        <?php endforeach ?></div>
    </fieldset>
    <?php endif;
    if ($data['sizes']): ?>
    <fieldset class="v-sizes"><legend>Розмір</legend><div>
        <?php foreach ($data['sizes'] as $slug => $size): ?>
        <label><input type="radio" name="attribute_pa_size" value="<?= esc_attr((string) $slug) ?>" data-fit="<?= esc_attr($size['fit']) ?>" <?php checked((string) $slug, $data['size']) ?>><b><?= esc_html($size['name']) ?></b><small><?= esc_html($size['fit']) ?></small></label>
        <?php endforeach ?></div>
    </fieldset>
    <?php endif ?>
    <p class="stock" role="status"></p>
    <?php do_action('woocommerce_before_add_to_cart_button') ?>
    <p class="price-now"><span>Ціна</span><strong data-total><?= wp_kses_post(wc_price((float) $product->get_variation_price('min', true))) ?></strong></p>
    <div class="add">
        <label class="qty"><span class="vh">Кількість</span><input type="number" name="quantity" value="1" min="1" max="99" inputmode="numeric"></label>
        <button type="submit" class="btn"><?= esc_html($product->single_add_to_cart_text()) ?></button>
    </div>
    <input type="hidden" name="add-to-cart" value="<?= esc_attr((string) $product->get_id()) ?>">
    <input type="hidden" name="product_id" value="<?= esc_attr((string) $product->get_id()) ?>">
    <input type="hidden" name="variation_id" value="">
</form>
<div class="buybar"><strong data-total></strong><button type="button" class="btn">До кошика</button></div>
