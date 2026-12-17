<?php

namespace Velo\Options;

/** Two colours of a colour attribute value: the swatch itself and the page background behind the product. */
final class Colors
{
    public const string TAXONOMY = 'pa_color';
    public const string PRODUCT_FIELD = '_velo_field';
    private const array FIELDS = ['velo_hex' => 'Колір зразка', 'velo_field' => 'Фон сторінки'];

    public static function boot(): void
    {
        add_action(self::TAXONOMY . '_add_form_fields', static fn () => self::inputs());
        add_action(self::TAXONOMY . '_edit_form_fields', static function (\WP_Term $term): void {
            echo '<tr class="form-field"><th scope="row">Кольори</th><td>';
            self::inputs($term->term_id);
            echo '</td></tr>';
        });
        add_action('created_' . self::TAXONOMY, self::save(...));
        add_action('edited_' . self::TAXONOMY, self::save(...));
        // Products without colour variations keep their background on the "General" tab.
        add_action('woocommerce_product_options_general_product_data', static function (): void {
            woocommerce_wp_text_input(['id' => self::PRODUCT_FIELD, 'label' => 'Фон картки', 'type' => 'color', 'desc_tip' => true, 'description' => 'Для товарів без вибору кольору.', 'value' => get_post_meta(get_the_ID(), self::PRODUCT_FIELD, true) ?: '#e4e0d8']);
        });
        add_action('woocommerce_admin_process_product_object', static function (\WC_Product $product): void {
            // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce has checked the nonce of the product form
            $color = sanitize_hex_color((string) wp_unslash($_POST[self::PRODUCT_FIELD] ?? ''));
            if ($color) {
                $product->update_meta_data(self::PRODUCT_FIELD, $color);
            }
        });
    }

    /** @return array{hex: string, field: string, ink: string} */
    public static function of(int $term): array
    {
        $hex = sanitize_hex_color((string) get_term_meta($term, 'velo_hex', true)) ?: '#8a8a86';
        $field = sanitize_hex_color((string) get_term_meta($term, 'velo_field', true)) ?: '#e4e0d8';

        return ['hex' => $hex, 'field' => $field, 'ink' => self::readable($hex, $field)];
    }

    /** Darkens a colour until big titles read on the page background and white text reads on it. */
    public static function readable(string $hex, string $field): string
    {
        for ($i = 0; $i < 30 && (self::contrast($hex, $field) < 3 || self::contrast($hex, '#ffffff') < 4.5); $i++) {
            $hex = '#' . implode('', array_map(static fn (string $c): string => sprintf('%02x', (int) (hexdec($c) * .94)), str_split(substr($hex, 1), 2)));
        }

        return $hex;
    }

    public static function contrast(string $a, string $b): float
    {
        $light = static function (string $hex): float {
            [$r, $g, $b] = array_map(static function (string $c): float {
                $v = hexdec($c) / 255;

                return $v <= .04045 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4;
            }, str_split(substr($hex, 1), 2));

            return .2126 * $r + .7152 * $g + .0722 * $b;
        };
        [$x, $y] = [$light($a), $light($b)];

        return (max($x, $y) + .05) / (min($x, $y) + .05);
    }

    private static function inputs(int $term = 0): void
    {
        $now = $term ? array_slice(self::of($term), 0, 2) : ['hex' => '#8a8a86', 'field' => '#e4e0d8'];
        wp_nonce_field('velo_color', 'velo_color_nonce', false);
        foreach (array_combine(array_keys(self::FIELDS), $now) as $key => $value) {
            printf('<p><label>%s<br><input type="color" name="%s" value="%s" style="width:80px"></label></p>', esc_html(self::FIELDS[$key]), esc_attr($key), esc_attr($value));
        }
    }

    private static function save(int $term): void
    {
        if (!isset($_POST['velo_color_nonce']) || !wp_verify_nonce(sanitize_key($_POST['velo_color_nonce']), 'velo_color') || !current_user_can('edit_term', $term)) {
            return;
        }
        foreach (array_keys(self::FIELDS) as $key) {
            update_term_meta($term, $key, (string) sanitize_hex_color((string) wp_unslash($_POST[$key] ?? '')));
        }
    }
}
