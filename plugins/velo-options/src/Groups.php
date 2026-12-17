<?php

namespace Velo\Options;

use InvalidArgumentException;

/** Option groups: what they hold and which products they belong to. */
final class Groups
{
    public const string TYPE = 'velo_options';
    public const string FIELDS = '_velo_fields';
    public const string PRODUCTS = '_velo_products';
    public const string CATEGORIES = '_velo_categories';

    /** @var array<int,?OptionSet> */
    private static array $cache = [];

    public static function boot(): void
    {
        add_action('init', static function (): void {
            register_post_type(self::TYPE, [
                'labels' => [
                    'name' => 'Опції товарів', 'singular_name' => 'Група опцій', 'menu_name' => 'Опції товарів', 'add_new_item' => 'Нова група опцій',
                    'edit_item' => 'Група опцій', 'new_item' => 'Нова група', 'search_items' => 'Шукати групу', 'not_found' => 'Груп ще немає',
                ],
                'public' => false, 'show_ui' => true, 'show_in_menu' => 'edit.php?post_type=product', 'supports' => ['title', 'page-attributes'],
                'capability_type' => 'product', 'map_meta_cap' => true,
            ]);
        });
        foreach (['save_post_' . self::TYPE, 'deleted_post', 'set_object_terms'] as $hook) {
            add_action($hook, self::flush(...), 99, 0);
        }
    }

    public static function flush(): void
    {
        self::$cache = [];
    }

    /** @param array<mixed> $fields @param list<int> $products @param list<int> $categories */
    public static function save(int $group, array $fields, array $products, array $categories): void
    {
        $set = OptionSet::fromArray($fields);
        update_post_meta($group, self::FIELDS, wp_slash((string) wp_json_encode($set->fields, JSON_UNESCAPED_UNICODE)));
        update_post_meta($group, self::PRODUCTS, array_values(array_unique(array_map('intval', $products))));
        update_post_meta($group, self::CATEGORIES, array_values(array_unique(array_map('intval', $categories))));
        self::flush();
    }

    /** @return list<array<string,mixed>> */
    public static function fields(int $group): array
    {
        return json_decode((string) get_post_meta($group, self::FIELDS, true), true) ?: [];
    }

    /** All groups of a product in one set, or null if it has no options. Takes the parent id, not a variation. */
    public static function forProduct(int $product): ?OptionSet
    {
        if (array_key_exists($product, self::$cache)) {
            return self::$cache[$product];
        }
        $terms = wc_get_product_term_ids($product, 'product_cat');
        foreach ($terms as $term) {
            $terms = [...$terms, ...get_ancestors($term, 'product_cat', 'taxonomy')];
        }
        $set = null;
        $groups = get_posts(['post_type' => self::TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC']]);
        foreach ($groups as $group) {
            $products = (array) get_post_meta($group->ID, self::PRODUCTS, true);
            $categories = (array) get_post_meta($group->ID, self::CATEGORIES, true);
            if (!in_array($product, $products, true) && !array_intersect($terms, $categories)) {
                continue;
            }
            try {
                $next = OptionSet::fromArray(self::fields($group->ID));
                $set = $set ? $set->merge($next) : $next;
            } catch (InvalidArgumentException $e) {
                wc_get_logger()->error("Option group {$group->ID} is skipped for product $product: {$e->getMessage()}", ['source' => 'velo-options']);
            }
        }

        return self::$cache[$product] = $set;
    }
}
