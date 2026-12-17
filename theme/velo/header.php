<?php defined('ABSPATH') || exit ?>
<!doctype html>
<html <?php language_attributes() ?>>
<head>
<meta charset="<?php bloginfo('charset') ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php wp_head() ?>
</head>
<body <?php body_class() ?><?= is_product() || is_front_page() ? ' style="' . esc_attr(velo_page_colors()) . '"' : '' ?>>
<?php wp_body_open() ?>
<a class="skip" href="#main">До вмісту</a>
<header class="top">
    <a class="logo" href="<?= esc_url(home_url('/')) ?>"><?= esc_html(get_bloginfo('name')) ?></a>
    <?php wp_nav_menu(['theme_location' => 'main', 'container' => 'nav', 'container_class' => 'menu', 'container_aria_label' => 'Головне меню', 'depth' => 1, 'fallback_cb' => false]) ?>
    <a class="cart" href="<?= esc_url(wc_get_cart_url()) ?>">Кошик <span><?= esc_html((string) (WC()->cart?->get_cart_contents_count() ?? 0)) ?></span></a>
    <details class="burger"><summary aria-label="Меню"><i></i></summary>
        <?php wp_nav_menu(['theme_location' => 'main', 'container' => 'nav', 'container_aria_label' => 'Меню для телефона', 'depth' => 1, 'fallback_cb' => false]) ?>
    </details>
</header>
<main id="main">
