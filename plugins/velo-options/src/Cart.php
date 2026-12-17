<?php

namespace Velo\Options;

use WC_Cart;
use WC_Order_Item;
use WC_Order_Item_Product;

/** Carries the selection from the product page to the order. The browser sends only ids: every price is counted here. */
final class Cart
{
    private const string KEY = 'velo_options';
    public const string SNAPSHOT = '_velo_options';

    public static function boot(): void
    {
        add_filter('woocommerce_add_to_cart_validation', self::validate(...), 10, 6);
        add_filter('woocommerce_add_cart_item_data', self::attach(...), 10, 2);
        add_action('woocommerce_cart_loaded_from_session', self::dropOutdated(...));
        add_action('woocommerce_before_calculate_totals', self::reprice(...), 20);
        add_filter('woocommerce_get_item_data', self::describe(...), 10, 2);
        add_action('woocommerce_checkout_create_order_line_item', self::toOrder(...), 10, 3);
        add_filter('woocommerce_order_again_cart_item_data', self::again(...), 10, 2);
        add_filter('woocommerce_hidden_order_itemmeta', static fn (array $keys): array => [...$keys, self::SNAPSHOT]);
    }

    /** @param array<string,mixed> $data filled when a past order is repeated */
    private static function validate(bool $ok, int $product, mixed $quantity = 1, mixed $variation = 0, mixed $attributes = [], array $data = []): bool
    {
        $set = Groups::forProduct($product);
        foreach ($set ? $set->quote($data[self::KEY] ?? self::posted())->errors : [] as $message) {
            wc_add_notice(esc_html($message), 'error');
            $ok = false;
        }

        return $ok;
    }

    /** @param array<string,mixed> $data @return array<string,mixed> */
    private static function attach(array $data, int $product): array
    {
        $set = Groups::forProduct($product);
        if (!$set) {
            return $data;
        }
        $clean = $set->quote($data[self::KEY] ?? self::posted())->input;
        unset($data[self::KEY]);

        return $clean ? $data + [self::KEY => $clean] : $data;
    }

    /** An option may be renamed or removed while the product waits in the cart. */
    private static function dropOutdated(WC_Cart $cart): void
    {
        foreach ($cart->get_cart() as $key => $item) {
            $set = Groups::forProduct($item['product_id']);
            $input = $item[self::KEY] ?? [];
            $quote = $set?->quote($input);
            if ($quote ? $quote->errors || $quote->input !== $input : $input) {
                $cart->remove_cart_item($key);
                wc_add_notice(sprintf('Опції товару «%s» змінилися. Оберіть їх ще раз.', esc_html($item['data']->get_name())), 'notice');
            }
        }
    }

    private static function reprice(WC_Cart $cart): void
    {
        foreach ($cart->get_cart() as $item) {
            $quote = self::quote($item);
            if ($quote && $quote->total) {
                // A fresh product: the one in the cart may already carry the options from the previous calculation.
                $base = wc_get_product($item['variation_id'] ?: $item['product_id']);
                $item['data']->set_price((string) ((Plugin::kopecks($base->get_price()) + $quote->total) / 100));
            }
        }
    }

    /** @param list<array<string,string>> $rows @param array<string,mixed> $item @return list<array<string,string>> */
    private static function describe(array $rows, array $item): array
    {
        foreach (self::quote($item)->lines ?? [] as $line) {
            $rows[] = ['key' => $line['label'], 'value' => self::text($line)];
        }

        return $rows;
    }

    /** @param array<string,mixed> $values */
    private static function toOrder(WC_Order_Item_Product $item, string $key, array $values): void
    {
        $quote = self::quote($values);
        if (!$quote || !$quote->lines) {
            return;
        }
        foreach ($quote->lines as $line) {
            $item->add_meta_data($line['label'], self::text($line));
        }
        $item->add_meta_data(self::SNAPSHOT, ['input' => $quote->input, 'lines' => $quote->lines, 'total' => $quote->total]);
    }

    /** @param array<string,mixed> $data @return array<string,mixed> */
    private static function again(array $data, WC_Order_Item $item): array
    {
        $snapshot = $item->get_meta(self::SNAPSHOT);

        return is_array($snapshot) ? $data + [self::KEY => $snapshot['input']] : $data;
    }

    /** @param array<string,mixed> $item */
    private static function quote(array $item): ?Quote
    {
        return empty($item[self::KEY]) ? null : Groups::forProduct($item['product_id'])?->quote($item[self::KEY]);
    }

    /** @param array{value: string, amount: int} $line */
    private static function text(array $line): string
    {
        return $line['amount'] ? "{$line['value']} (+" . Plugin::money($line['amount']) . ')' : $line['value'];
    }

    /** @return array<mixed> */
    private static function posted(): array
    {
        // phpcs:ignore WordPress.Security.NonceVerification -- a public add-to-cart form; OptionSet::quote() checks every value
        return isset($_POST['velo']) && is_array($_POST['velo']) ? wp_unslash($_POST['velo']) : [];
    }
}
