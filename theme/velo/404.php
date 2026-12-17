<?php
defined('ABSPATH') || exit;
get_header() ?>
<article class="text-page"><h1>Не туди звернули</h1><div class="page-body"><p>Такої сторінки немає. Можливо, товар закінчився або посилання застаріло.</p><p><a class="btn" href="<?= esc_url(wc_get_page_permalink('shop')) ?>">До каталогу</a></p></div></article>
<?php get_footer();
