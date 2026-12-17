<?php

use Velo\Options\Plugin;

/**
 * @var list<array<string,mixed>> $fields
 * @var array<string,string> $now
 * @var int $base
 */
defined('ABSPATH') || exit;

$extra = static fn (int $price): string => $price ? '+' . Plugin::money($price) : 'без доплати';
?>
<div class="velo-options" data-fields="<?= esc_attr((string) wp_json_encode($fields)) ?>" data-base="<?= esc_attr((string) $base) ?>">
<?php foreach ($fields as $field):
    $name = "velo[{$field['id']}]";
    $id = "velo-{$field['id']}";
    $value = $now[$field['id']] ?? '';
    ?>
    <fieldset class="ko-field ko-<?= esc_attr($field['type']) ?>" data-field="<?= esc_attr($field['id']) ?>">
    <?php if ($field['type'] === 'choice'):
        $value = $value ?: ($field['required'] ? $field['choices'][0]['id'] : ''); ?>
        <legend><?= esc_html($field['label']) ?></legend>
        <div class="ko-tiles">
        <?php if (!$field['required']): ?>
            <label class="ko-tile"><input type="radio" name="<?= esc_attr($name) ?>" value="" <?php checked($value, '') ?>><b>Не потрібно</b><em></em></label>
        <?php endif;
        foreach ($field['choices'] as $choice): ?>
            <label class="ko-tile"><input type="radio" name="<?= esc_attr($name) ?>" value="<?= esc_attr($choice['id']) ?>" <?php checked($value, $choice['id']) ?>>
                <?php if ($choice['swatch']): ?><i style="--c:<?= esc_attr($choice['swatch']) ?>"></i><?php endif ?>
                <b><?= esc_html($choice['label']) ?></b><small><?= esc_html($choice['note']) ?></small><em><?= esc_html($extra($choice['price'])) ?></em></label>
        <?php endforeach ?>
        </div>
    <?php elseif ($field['type'] === 'toggle'): ?>
        <label class="ko-line"><input type="checkbox" name="<?= esc_attr($name) ?>" value="1" <?php checked($value, '1') ?>><b><?= esc_html($field['label']) ?></b><em><?= esc_html($extra($field['price'])) ?></em></label>
    <?php elseif ($field['type'] === 'quantity'): ?>
        <div class="ko-line"><label for="<?= esc_attr($id) ?>"><b><?= esc_html($field['label']) ?></b></label><em><?= esc_html(Plugin::money($field['price'])) ?> за шт.</em>
            <input id="<?= esc_attr($id) ?>" type="number" inputmode="numeric" name="<?= esc_attr($name) ?>" value="<?= esc_attr($value ?: '0') ?>" min="0" max="<?= esc_attr((string) $field['max']) ?>"></div>
    <?php else: ?>
        <legend><label for="<?= esc_attr($id) ?>"><?= esc_html($field['label']) ?><?= $field['price'] ? ', ' . esc_html(Plugin::money($field['price'])) . ' за знак' : '' ?></label></legend>
        <input id="<?= esc_attr($id) ?>" type="text" name="<?= esc_attr($name) ?>" value="<?= esc_attr($value) ?>" maxlength="<?= esc_attr((string) $field['max']) ?>" autocomplete="off" data-engrave placeholder="До <?= esc_attr((string) $field['max']) ?> знаків">
    <?php endif ?>
        <p class="ko-error" role="alert" hidden></p>
    </fieldset>
<?php endforeach ?>
    <div class="ko-sum" aria-live="polite" hidden><ul></ul><p><span>Разом</span><strong></strong></p></div>
</div>
