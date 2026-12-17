FROM wordpress:7.2-php8.3-apache
ADD --chmod=755 https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar /usr/local/bin/wp
ADD --chmod=755 https://phar.phpunit.de/phpunit-12.phar /usr/local/bin/phpunit
COPY site.conf /etc/apache2/conf-enabled/site.conf
COPY site.ini /usr/local/etc/php/conf.d/site.ini
RUN a2enmod deflate expires headers rewrite
