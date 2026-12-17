<?php
/** Catalog with filters made of plain links. Overrides archive-product.php @version 8.6.0 */
defined('ABSPATH') || exit;

$term = is_product_taxonomy() ? get_queried_object() : null;
$base = $term ? get_term_link($term) : wc_get_page_permalink('shop');
$query = array_map(static fn (mixed $v): string => sanitize_text_field(is_string($v) ? wp_unslash($v) : ''), array_intersect_key($_GET, array_flip(['filter_color', 'filter_size', 'min_price', 'max_price', 'stock', 'orderby', 's', 'post_type'])));
$url = static fn (array $change): string => add_query_arg(array_filter([...$query, ...$change], static fn (?string $v): bool => $v !== null && $v !== ''), $base);
$toggle = static function (string $key, string $slug) use ($query, $url): array {
    $now = array_filter(explode(',', $query[$key] ?? ''));
    $on = in_array($slug, $now, true);

    return [$on, $url([$key => implode(',', $on ? array_diff($now, [$slug]) : [...$now, $slug])])];
};
$ids = wc_get_products(['limit' => -1, 'return' => 'ids', 'status' => 'publish', 'visibility' => 'catalog'] + ($term && $term->taxonomy === 'product_cat' ? ['category' => [$term->slug]] : []));
$terms = static fn (string $taxonomy): array => $ids ? array_filter((array) get_terms(['taxonomy' => $taxonomy, 'object_ids' => $ids]), static fn ($t): bool => $t instanceof WP_Term) : [];
$prices = [['', '', 'Будь-яка'], ['', '1000', 'до 1 000 ₴'], ['1000', '5000', '1 000-5 000 ₴'], ['5000', '25000', '5 000-25 000 ₴'], ['25000', '', 'від 25 000 ₴']];
$top = get_terms(['taxonomy' => 'product_cat', 'parent' => $term && $term->taxonomy === 'product_cat' ? ($term->parent ?: $term->term_id) : 0, 'hide_empty' => true, 'orderby' => 'menu_order']);
$active = array_diff_key($query, array_flip(['orderby', 's', 'post_type']));

get_header();
?>
<div class="catalog">
    <header class="catalog-head">
        <?php if ($term): ?><p class="crumb"><a href="<?= esc_url(wc_get_page_permalink('shop')) ?>">Каталог</a><?php if ($term->parent && ($parent = get_term($term->parent)) instanceof WP_Term): ?> / <a href="<?= esc_url((string) get_term_link($parent)) ?>"><?= esc_html($parent->name) ?></a><?php endif ?></p><?php endif ?>
        <h1><?= esc_html($term->name ?? (is_search() ? 'Пошук: ' . get_search_query(false) : 'Каталог')) ?></h1>
        <?php if (is_array($top) && $top): ?>
        <nav class="chips" aria-label="Категорії"><?php foreach ($top as $item): ?><a href="<?= esc_url((string) get_term_link($item)) ?>" <?= $term && $item->term_id === $term->term_id ? 'aria-current="page"' : '' ?>><?= esc_html($item->name) ?></a><?php endforeach ?></nav>
        <?php endif ?>
    </header>
    <?php woocommerce_output_all_notices() ?>
    <details class="filters" <?= $active ? 'open' : '' ?>>
        <summary>Фільтр<?= $active ? ': ' . count($active) : '' ?></summary>
        <div class="filters-body">
        <?php if ($colors = $terms('pa_color')): ?>
            <section><h2>Колір</h2><p class="f-colors"><?php foreach ($colors as $item):
                [$on, $link] = $toggle('filter_color', $item->slug); ?><a rel="nofollow" href="<?= esc_url($link) ?>" <?= $on ? 'aria-current="true"' : '' ?>><i style="--c:<?= esc_attr(Velo\Options\Colors::of($item->term_id)['hex']) ?>"></i><?= esc_html($item->name) ?></a><?php endforeach ?></p></section>
        <?php endif;
        if ($sizes = $terms('pa_size')): ?>
            <section><h2>Розмір</h2><p class="f-sizes"><?php foreach ($sizes as $item):
                [$on, $link] = $toggle('filter_size', $item->slug); ?><a rel="nofollow" href="<?= esc_url($link) ?>" <?= $on ? 'aria-current="true"' : '' ?>><?= esc_html($item->name) ?></a><?php endforeach ?></p></section>
        <?php endif ?>
            <section><h2>Ціна</h2><p class="f-price"><?php foreach ($prices as [$min, $max, $label]):
                $on = ($query['min_price'] ?? '') === $min && ($query['max_price'] ?? '') === $max; ?><a rel="nofollow" href="<?= esc_url($url(['min_price' => $min, 'max_price' => $max])) ?>" <?= $on ? 'aria-current="true"' : '' ?>><?= esc_html($label) ?></a><?php endforeach ?></p></section>
            <section><h2>Наявність</h2><p class="f-price"><?php $on = ($query['stock'] ?? '') === '1' ?><a rel="nofollow" href="<?= esc_url($url(['stock' => $on ? '' : '1'])) ?>" <?= $on ? 'aria-current="true"' : '' ?>>Лише в наявності</a></p></section>
        </div>
        <?php if ($active): ?><a class="lnk" href="<?= esc_url($base) ?>">Скинути фільтр</a><?php endif ?>
    </details>
    <div class="sort"><span><?= esc_html(sprintf('Товарів: %d', wc_get_loop_prop('total'))) ?></span>
        <?php foreach (['menu_order' => 'Рекомендовані', 'price' => 'Дешевші', 'price-desc' => 'Дорожчі'] as $key => $label): ?>
            <a rel="nofollow" href="<?= esc_url($url(['orderby' => $key === 'menu_order' ? '' : $key])) ?>" <?= ($query['orderby'] ?? 'menu_order') === $key ? 'aria-current="true"' : '' ?>><?= esc_html($label) ?></a>
        <?php endforeach ?>
    </div>
    <?php if (woocommerce_product_loop()): ?>
        <ul class="grid"><?php while (have_posts()) {
            the_post();
            wc_get_template_part('content', 'product');
        } ?></ul>
        <?php woocommerce_pagination();
    else: ?>
        <p class="nothing">За цими умовами нічого немає. <a class="lnk" href="<?= esc_url($base) ?>">Показати все</a></p>
    <?php endif ?>
</div>
<?php get_footer();
