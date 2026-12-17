<?php

namespace Velo\Options;

final class Plugin
{
    public static function boot(): void
    {
        Groups::boot();
        Colors::boot();
        ProductForm::boot();
        Cart::boot();
        if (is_admin()) {
            GroupEditor::boot();
        }
    }

    /** "2 450 ₴" as plain text, for places that do not take HTML. */
    public static function money(int $kopecks): string
    {
        return html_entity_decode(wp_strip_all_tags(wc_price($kopecks / 100, ['decimals' => $kopecks % 100 ? 2 : 0])), ENT_QUOTES, 'UTF-8');
    }

    public static function kopecks(string|float|int $price): int
    {
        return (int) round((float) $price * 100);
    }

    public static function asset(string $file): array
    {
        return [plugins_url("assets/$file", VELO_OPTIONS_FILE), (string) filemtime(dirname(VELO_OPTIONS_FILE) . "/assets/$file")];
    }
}
