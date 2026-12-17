<?php

defined('ABSPATH') || exit;

// Ukrainian checkout: no postcode or region, the address line holds a branch number or a street.
add_filter('woocommerce_get_country_locale', static function (array $locale): array {
    $locale['UA'] = array_replace_recursive($locale['UA'] ?? [], [
        'city' => ['label' => 'Місто або село', 'priority' => 45],
        'address_1' => ['label' => 'Відділення або вулиця й будинок', 'placeholder' => '', 'priority' => 50],
        'address_2' => ['hidden' => true, 'required' => false],
        'postcode' => ['hidden' => true, 'required' => false],
        'state' => ['hidden' => true, 'required' => false],
    ]);

    return $locale;
});
