<?php
/** Overrides single-product.php @version 1.6.4 */
defined('ABSPATH') || exit;
get_header();
while (have_posts()) {
    the_post();
    wc_get_template_part('content', 'single-product');
}
get_footer();
