<?php
defined('ABSPATH') || exit;
get_header();
while (have_posts()) {
    the_post();
    $wide = is_cart() || is_checkout() || is_account_page();
    echo '<article class="text-page' . ($wide ? ' page-wide' : '') . '"><h1>' . esc_html(get_the_title()) . '</h1><div class="page-body">';
    the_content();
    echo '</div></article>';
}
get_footer();
