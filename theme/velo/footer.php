<?php defined('ABSPATH') || exit ?>
</main>
<footer class="foot">
    <span class="logo"><?= esc_html(get_bloginfo('name')) ?></span>
    <?php wp_nav_menu(['theme_location' => 'footer', 'container' => 'nav', 'container_aria_label' => 'Меню підвалу', 'depth' => 1, 'fallback_cb' => false]) ?>
    <a href="mailto:shop@example.com">shop@example.com</a>
</footer>
<?php wp_footer() ?>
</body>
</html>
