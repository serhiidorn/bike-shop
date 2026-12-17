<?php

use Velo\Options\Cart;
use Velo\Options\Groups;

final class CartTest extends ShopTestCase
{
    public function testOptionsAreAddedToTheVariationPrice(): void
    {
        $this->add(['saddle' => 'brown', 'name' => 'Вітер'], 2);
        self::assertSame(2 * (38900.0 + 2450 + 200), (float) WC()->cart->get_subtotal());
        WC()->cart->calculate_totals(); // counting again must not add the options twice
        self::assertSame(83100.0, (float) WC()->cart->get_subtotal());
    }

    public function testPriceFromTheBrowserIsIgnored(): void
    {
        $_REQUEST['price'] = '1';
        $this->add(['saddle' => 'brown', 'price' => '1', 'total' => '1', 'amount' => ['saddle' => 0]]);
        unset($_REQUEST['price']);
        self::assertSame(41350.0, (float) WC()->cart->get_subtotal());
    }

    public function testRequiredAndWrongOptionsStopTheProduct(): void
    {
        foreach ([[], ['saddle' => 'gold'], ['saddle' => 'black', 'name' => '<script>']] as $options) {
            wc_clear_notices();
            self::assertFalse($this->add($options));
            self::assertSame(1, wc_notice_count('error'));
        }
        self::assertTrue(WC()->cart->is_empty());
    }

    public function testRequiredOptionCannotBeSkippedThroughTheApi(): void
    {
        $request = new WP_REST_Request('POST', '/wc/store/v1/cart/add-item');
        $request->set_header('Nonce', wp_create_nonce('wc_store_api'));
        $request->set_body_params(['id' => $this->variation, 'quantity' => 1]);
        $response = rest_do_request($request);
        self::assertSame(400, $response->get_status());
        self::assertStringContainsString('Сідло', $response->get_data()['message']);
        self::assertTrue(WC()->cart->is_empty());
    }

    public function testDifferentOptionsAreDifferentLines(): void
    {
        $a = $this->add(['saddle' => 'black']);
        $b = $this->add(['saddle' => 'brown']);
        self::assertNotSame($a, $b);
        self::assertSame($a, $this->add(['saddle' => 'black']));
        self::assertCount(2, WC()->cart->get_cart());
    }

    public function testBlockCartShowsOptions(): void
    {
        $this->add(['saddle' => 'brown', 'name' => 'Вітер']);
        $item = rest_do_request(new WP_REST_Request('GET', '/wc/store/v1/cart'))->get_data()['items'][0];
        $item = json_decode((string) wp_json_encode($item), true);
        self::assertSame(['Сідло', 'Напис'], array_column($item['item_data'], 'key'));
        self::assertStringContainsString('Вітер', $item['item_data'][1]['value']);
        self::assertSame('4155000', $item['prices']['price']);
    }

    public function testChangedOptionLeavesTheCart(): void
    {
        $this->add(['saddle' => 'brown']);
        $fields = self::FIELDS;
        $fields[0]['choices'][1]['id'] = 'honey';
        Groups::save($this->group, $fields, [$this->bike->get_id()], []);
        do_action('woocommerce_cart_loaded_from_session', WC()->cart);
        self::assertTrue(WC()->cart->is_empty());
        self::assertSame(1, wc_notice_count('notice'));
    }

    public function testOrderKeepsOptionsAfterTheCatalogChanges(): void
    {
        $this->add(['saddle' => 'brown', 'name' => 'Вітер']);
        $id = $this->order()->get_id();
        $fields = self::FIELDS;
        $fields[0]['choices'][1]['price'] = 999900;
        $fields[0]['label'] = 'Інше';
        Groups::save($this->group, $fields, [$this->bike->get_id()], []);

        $order = wc_get_order($id);
        $item = current($order->get_items());
        self::assertSame(41550.0, (float) $order->get_total());
        self::assertStringContainsString('Коричневе', $item->get_meta('Сідло'));
        self::assertStringContainsString('Вітер', $item->get_meta('Напис'));
        self::assertSame(['saddle' => 'brown', 'name' => 'Вітер'], $item->get_meta(Cart::SNAPSHOT)['input']);
        self::assertNotContains(Cart::SNAPSHOT, array_column(array_map(static fn ($m): array => (array) $m, $item->get_formatted_meta_data()), 'key'));
    }

    public function testStockGoesDownAndComesBack(): void
    {
        $this->add(['saddle' => 'black'], 2);
        $order = $this->order();
        $order->update_status('processing');
        self::assertSame(1, $this->stock());
        $order->update_status('cancelled');
        self::assertSame(3, $this->stock());
    }

    public function testMoreThanInStockIsRefusedAcrossDifferentOptions(): void
    {
        $this->add(['saddle' => 'black'], 2);
        self::assertFalse($this->add(['saddle' => 'brown'], 2));
        self::assertSame(2, WC()->cart->get_cart_contents_count());
    }

    public function testGroupOfACategoryCoversItsChildren(): void
    {
        $parent = wp_insert_term('Велосипеди ' . wp_rand(), 'product_cat')['term_id'];
        $child = wp_insert_term('Міські ' . wp_rand(), 'product_cat', ['parent' => $parent])['term_id'];
        $product = new WC_Product_Simple();
        $product->set_props(['name' => 'Проспект', 'regular_price' => '100', 'category_ids' => [$child]]);
        $product->save();
        self::assertNull(Groups::forProduct($product->get_id()));
        Groups::save($this->group, self::FIELDS, [], [$parent]);
        self::assertNotNull(Groups::forProduct($product->get_id()));
        self::assertNull(Groups::forProduct($this->bike->get_id()));
    }
}
