<?php

use Velo\Options\Groups;
use PHPUnit\Framework\TestCase;

abstract class ShopTestCase extends TestCase
{
    protected const array FIELDS = [
        ['id' => 'saddle', 'type' => 'choice', 'label' => 'Сідло', 'required' => true, 'choices' => [['id' => 'black', 'label' => 'Чорне', 'price' => 0], ['id' => 'brown', 'label' => 'Коричневе', 'price' => 245000]]],
        ['id' => 'name', 'type' => 'text', 'label' => 'Напис', 'price' => 4000, 'max' => 8],
    ];
    protected WC_Product_Variable $bike;
    protected int $variation;
    protected int $group;

    protected function setUp(): void
    {
        foreach (['woocommerce_currency' => 'UAH', 'woocommerce_price_num_decimals' => '2', 'woocommerce_calc_taxes' => 'no', 'woocommerce_manage_stock' => 'yes', 'woocommerce_custom_orders_table_enabled' => 'yes', 'woocommerce_coming_soon' => 'no'] as $name => $value) {
            update_option($name, $value);
        }
        foreach (get_posts(['post_type' => ['product', 'product_variation', Groups::TYPE], 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids']) as $id) {
            wp_delete_post($id, true);
        }
        $this->bike = new WC_Product_Variable();
        $size = new WC_Product_Attribute();
        $size->set_name('size');
        $size->set_options(['M', 'L']);
        $size->set_variation(true);
        $this->bike->set_props(['name' => 'Мандрівник', 'status' => 'publish', 'attributes' => [$size]]);
        $this->bike->save();
        $variation = new WC_Product_Variation();
        $variation->set_props(['parent_id' => $this->bike->get_id(), 'attributes' => ['size' => 'M'], 'regular_price' => '38900', 'sku' => 'T-' . wp_rand(), 'manage_stock' => true, 'stock_quantity' => 3]);
        $this->variation = $variation->save();
        $this->group = (int) wp_insert_post(['post_type' => Groups::TYPE, 'post_status' => 'publish', 'post_title' => 'Тест']);
        Groups::save($this->group, self::FIELDS, [$this->bike->get_id()], []);

        wc_load_cart();
        WC()->cart->empty_cart();
        wc_clear_notices();
        $_POST = [];
    }

    /** As if the form of the product page was sent. @param array<string,mixed> $options */
    protected function add(array $options, int $quantity = 1): string|false
    {
        $_POST = ['velo' => $options];
        $product = $this->bike->get_id();
        $ok = apply_filters('woocommerce_add_to_cart_validation', true, $product, $quantity, $this->variation, ['attribute_size' => 'M']);
        $key = $ok ? WC()->cart->add_to_cart($product, $quantity, $this->variation, ['attribute_size' => 'M']) : false;
        $_POST = [];
        WC()->cart->calculate_totals();

        return $key;
    }

    protected function order(string $payment = 'cod'): WC_Order
    {
        $id = WC()->checkout()->create_order(['payment_method' => $payment, 'billing_first_name' => 'Тест', 'billing_email' => 'test@example.com', 'billing_country' => 'UA']);
        self::assertIsInt($id);

        return wc_get_order($id);
    }

    protected function stock(): int
    {
        return (int) wc_get_product($this->variation)->get_stock_quantity();
    }
}
