<?php
defined('ABSPATH') || exit;
get_header();
$hero = velo_hero();
if ($hero):
    $data = velo_variations($hero);
    $look = velo_look($hero);
    ?>
<section class="hero" data-switch>
    <h1>Ваш колір</h1>
    <?= wp_get_attachment_image($look['image'], 'full', false, ['class' => 'bike', 'data-bike' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width:900px) 100vw, 74vw', 'alt' => 'Велосипед «' . $hero->get_name() . '»']) ?>
    <div class="hero-text"><p><?= esc_html(get_bloginfo('description')) ?></p></div>
    <div class="hero-colors" role="group" aria-label="Колір велосипеда">
        <?php foreach ($data['colors'] as $slug => $color): ?>
            <button type="button" aria-pressed="<?= $slug === $data['color'] ? 'true' : 'false' ?>" aria-label="<?= esc_attr($color['name']) ?>" style="--c:<?= esc_attr($color['hex']) ?>"
                data-ink="<?= esc_attr($color['ink']) ?>" data-field="<?= esc_attr($color['field']) ?>" data-src="<?= esc_url((string) wp_get_attachment_image_url($color['image'], 'full')) ?>" data-href="<?= esc_url(add_query_arg('attribute_pa_color', $slug, $hero->get_permalink())) ?>"></button>
        <?php endforeach ?>
    </div>
    <p class="hero-cta"><a class="btn" data-link href="<?= esc_url($hero->get_permalink()) ?>"><?= esc_html($hero->get_name()) ?> від <?= wp_kses_post(wc_price((float) $hero->get_variation_price('min', true))) ?></a></p>
</section>
<?php endif;

$block = static function (string $title, string $category, int $limit, string $link) use ($hero): void {
    $products = wc_get_products(['category' => [$category], 'limit' => $limit, 'orderby' => 'menu_order', 'order' => 'ASC', 'status' => 'publish', 'exclude' => $hero ? [$hero->get_id()] : []]);
    if (!$products) {
        return;
    }
    printf('<section class="shelf"><div class="shelf-head"><h2>%s</h2><a class="lnk" href="%s">%s</a></div><ul class="grid">', esc_html($title), esc_url((string) get_term_link($category, 'product_cat')), esc_html($link));
    foreach ($products as $item) {
        $GLOBALS['post'] = get_post($item->get_id());
        setup_postdata($GLOBALS['post']);
        wc_get_template_part('content', 'product');
    }
    echo '</ul></section>';
    wp_reset_postdata();
};
$block('На кожну дорогу', 'velosypedy', 4, 'Усі велосипеди');
$block('Одягнутись і рушати', 'odiah-i-sholomy', 4, 'Одяг і шоломи');
?>
<section class="svc"><h2>Далі все просто</h2>
    <dl>
        <div><dt>Доставка</dt><dd>По всій Україні. Вартість видно в кошику ще до оформлення.</dd></div>
        <div><dt>Оплата</dt><dd>Карткою онлайн, при отриманні або переказом на рахунок.</dd></div>
        <div><dt>Сервіс</dt><dd>Зберемо велосипед, налаштуємо гальма й передачі перед відправкою.</dd></div>
    </dl>
</section>
<?php get_footer();
