<?php

// A real WordPress with WooCommerce on a separate database. The network and mail are closed.
if (getenv('WORDPRESS_DB_NAME') !== 'velo_test') {
    fwrite(STDERR, "Run the tests with bin/app test\n");
    exit(1);
}
putenv('WAYFORPAY_ACCOUNT=shop_test');
putenv('WAYFORPAY_SECRET=secret');
$_SERVER += ['HTTP_HOST' => 'test.local', 'REMOTE_ADDR' => '198.51.100.7', 'REQUEST_METHOD' => 'GET', 'SERVER_PROTOCOL' => 'HTTP/1.1'];
define('WP_DISABLE_FATAL_ERROR_HANDLER', true);
require '/var/www/html/wp-load.php';
add_filter('pre_http_request', static fn () => new WP_Error('blocked', 'network is off in tests'));
add_filter('pre_wp_mail', '__return_true');
require __DIR__ . '/ShopTestCase.php';
