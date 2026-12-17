<?php

namespace Velo\Options;

use InvalidArgumentException;
use WP_Post;

/** The admin screen of an option group. The editor is plain JavaScript that keeps the fields as JSON in a hidden input. */
final class GroupEditor
{
    private const string NONCE = 'velo_group';

    public static function boot(): void
    {
        add_action('add_meta_boxes_' . Groups::TYPE, static function (): void {
            add_meta_box('velo-fields', 'Опції', self::fields(...), Groups::TYPE, 'normal', 'high');
            add_meta_box('velo-where', 'Де показувати', self::where(...), Groups::TYPE, 'side');
        });
        add_action('save_post_' . Groups::TYPE, self::save(...));
        add_action('admin_enqueue_scripts', self::assets(...));
        add_action('admin_notices', self::notice(...));
        add_filter('manage_' . Groups::TYPE . '_posts_columns', static fn (array $columns): array => array_slice($columns, 0, 2, true) + ['velo_fields' => 'Опції', 'velo_where' => 'Де показувати']);
        add_action('manage_' . Groups::TYPE . '_posts_custom_column', self::column(...), 10, 2);
    }

    private static function assets(): void
    {
        $screen = get_current_screen();
        if ($screen?->post_type !== Groups::TYPE || $screen->base !== 'post') {
            return;
        }
        wp_enqueue_media();
        wp_enqueue_style('woocommerce_admin_styles');
        wp_enqueue_script('wc-enhanced-select');
        [$url, $version] = Plugin::asset('editor.css');
        wp_enqueue_style('velo-editor', $url, [], $version);
        [$url, $version] = Plugin::asset('editor.js');
        wp_enqueue_script('velo-editor', $url, ['media-editor'], $version, ['in_footer' => true]);
    }

    private static function fields(WP_Post $post): void
    {
        $fields = Groups::fields($post->ID);
        $draft = get_transient("velo_draft_{$post->ID}");
        if (is_array($draft)) {
            $fields = $draft['fields'];
        }
        $pictures = [];
        foreach ($fields as $field) {
            foreach ([$field, ...($field['choices'] ?? [])] as $row) {
                if (!empty($row['layer'])) {
                    $pictures[$row['layer']] = (string) wp_get_attachment_image_url((int) $row['layer'], 'thumbnail');
                }
            }
        }
        wp_nonce_field(self::NONCE, 'velo_nonce');
        printf('<input type="hidden" name="velo_fields" id="velo-json" value="%s">', esc_attr((string) wp_json_encode($fields, JSON_UNESCAPED_UNICODE)));
        printf('<div id="velo-editor" data-pictures="%s"></div>', esc_attr((string) wp_json_encode((object) $pictures)));
        echo '<p class="description">Ціни в гривнях. Опція з умовою з’являється лише тоді, коли в опції вище вибрано потрібне значення.</p>';
    }

    private static function where(WP_Post $post): void
    {
        $products = array_filter((array) get_post_meta($post->ID, Groups::PRODUCTS, true));
        $categories = array_filter((array) get_post_meta($post->ID, Groups::CATEGORIES, true));
        echo '<p><label for="velo-products"><b>Товари</b></label></p><select id="velo-products" class="wc-product-search" multiple style="width:100%" name="velo_products[]" data-placeholder="Почніть вводити назву" data-action="woocommerce_json_search_products">';
        foreach ($products as $id) {
            $product = wc_get_product($id);
            if ($product) {
                printf('<option value="%d" selected>%s</option>', (int) $id, esc_html($product->get_name()));
            }
        }
        echo '</select><p><b>Категорії</b></p><ul class="velo-cats">';
        foreach (get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]) as $term) {
            printf('<li><label><input type="checkbox" name="velo_categories[]" value="%d" %s> %s</label></li>', $term->term_id, checked(in_array($term->term_id, $categories, true), true, false), esc_html($term->name));
        }
        echo '</ul>';
    }

    private static function save(int $post): void
    {
        if (!isset($_POST['velo_nonce']) || !wp_verify_nonce(sanitize_key($_POST['velo_nonce']), self::NONCE) || !current_user_can('edit_post', $post) || wp_is_post_autosave($post)) {
            return;
        }
        $fields = json_decode((string) wp_unslash($_POST['velo_fields'] ?? '[]'), true);
        $fields = is_array($fields) ? map_deep($fields, static fn (mixed $v): mixed => is_string($v) ? sanitize_text_field($v) : $v) : [];
        try {
            Groups::save($post, $fields, (array) ($_POST['velo_products'] ?? []), (array) ($_POST['velo_categories'] ?? []));
            delete_transient("velo_draft_$post");
        } catch (InvalidArgumentException $e) {
            // The shop keeps the last correct version; the owner's edits come back to the screen with the reason.
            set_transient("velo_draft_$post", ['fields' => $fields, 'error' => $e->getMessage()], HOUR_IN_SECONDS);
        }
    }

    private static function notice(): void
    {
        $post = get_current_screen()?->post_type === Groups::TYPE ? get_post() : null;
        $draft = $post ? get_transient("velo_draft_{$post->ID}") : null;
        if (is_array($draft)) {
            printf('<div class="notice notice-error"><p><b>Опції не збережено.</b> %s У магазині діє попередня версія.</p></div>', esc_html($draft['error']));
        }
    }

    private static function column(string $column, int $post): void
    {
        if ($column === 'velo_fields') {
            echo esc_html(implode(', ', array_column(Groups::fields($post), 'label')));
        } elseif ($column === 'velo_where') {
            $names = array_map(static fn (int $id): string => (string) get_the_title($id), array_filter((array) get_post_meta($post, Groups::PRODUCTS, true)));
            foreach (array_filter((array) get_post_meta($post, Groups::CATEGORIES, true)) as $id) {
                $term = get_term($id);
                $names[] = $term instanceof \WP_Term ? "категорія «{$term->name}»" : '';
            }
            echo esc_html(implode(', ', array_filter($names)));
        }
    }
}
