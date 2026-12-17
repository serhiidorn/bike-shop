<?php

namespace Velo\Options;

use InvalidArgumentException;

/**
 * The options of one product and the rules that price them.
 * No WordPress here: assets/price.js repeats the same rules, tests/cases.json checks both.
 */
final readonly class OptionSet
{
    public const array TYPES = ['choice', 'toggle', 'quantity', 'text'];
    private const int MAX_PRICE = 100_000_000;

    /** @param list<array<string,mixed>> $fields */
    private function __construct(public array $fields)
    {
    }

    /**
     * Checks and normalizes raw settings. A condition may only look at an earlier field, so loops are impossible.
     *
     * @param array<mixed> $raw
     */
    public static function fromArray(array $raw): self
    {
        $fields = [];
        foreach (array_values($raw) as $row) {
            $id = self::id($row['id'] ?? '');
            $label = trim((string) ($row['label'] ?? ''));
            $type = $row['type'] ?? '';
            if ($label === '') {
                throw new InvalidArgumentException('У кожної опції має бути назва.');
            }
            if (isset($fields[$id])) {
                throw new InvalidArgumentException("Код «{$id}» повторюється.");
            }
            if (!in_array($type, self::TYPES, true)) {
                throw new InvalidArgumentException("Невідомий вид опції «{$label}».");
            }
            $field = ['id' => $id, 'type' => $type, 'label' => $label, 'required' => !empty($row['required'])];
            if ($type === 'choice') {
                $field['choices'] = self::choices($row['choices'] ?? [], $label);
            } else {
                $field['price'] = self::price($row['price'] ?? 0, $label);
                $field['layer'] = $type === 'toggle' ? (int) ($row['layer'] ?? 0) : 0;
            }
            if ($type === 'quantity' || $type === 'text') {
                $field['max'] = max(1, min(200, (int) ($row['max'] ?? 10)));
            }
            $when = $row['when'] ?? null;
            if (!empty($when['field'])) {
                $parent = $fields[$when['field']] ?? throw new InvalidArgumentException("Умова опції «{$label}» посилається на опцію, якої немає вище.");
                $value = (string) ($when['value'] ?? '');
                $known = match ($parent['type']) {
                    'choice' => in_array($value, array_column($parent['choices'], 'id'), true),
                    'toggle' => $value === '1',
                    default => false,
                };
                if (!$known) {
                    throw new InvalidArgumentException("Умова опції «{$label}» посилається на значення, якого немає.");
                }
                $field['when'] = ['field' => $parent['id'], 'value' => $value];
            }
            $fields[$id] = $field;
        }

        return new self(array_values($fields));
    }

    public function merge(self $other): self
    {
        return self::fromArray([...$this->fields, ...$other->fields]);
    }

    /** @param array<mixed> $input raw values from the customer, field id => value */
    public function quote(array $input): Quote
    {
        $clean = $lines = $errors = [];
        $total = 0;
        foreach ($this->fields as $field) {
            $id = $field['id'];
            if (isset($field['when']) && (string) ($clean[$field['when']['field']] ?? '') !== $field['when']['value']) {
                continue;
            }
            $raw = is_scalar($input[$id] ?? null) ? (string) $input[$id] : '';
            $value = null;
            $amount = 0;
            switch ($field['type']) {
                case 'choice':
                    if ($raw === '') {
                        break;
                    }
                    $choice = array_column($field['choices'], null, 'id')[$raw] ?? null;
                    if (!$choice) {
                        $errors[$id] = "«{$field['label']}»: такого варіанта вже немає.";
                        break;
                    }
                    [$clean[$id], $value, $amount] = [$raw, $choice['label'], $choice['price']];
                    break;
                case 'toggle':
                    if ($raw === '1') {
                        [$clean[$id], $value, $amount] = ['1', 'так', $field['price']];
                    }
                    break;
                case 'quantity':
                    if ($raw === '' || $raw === '0') {
                        break;
                    }
                    if (!preg_match('/^\d{1,3}$/', $raw) || (int) $raw > $field['max']) {
                        $errors[$id] = "«{$field['label']}»: від 0 до {$field['max']}.";
                        break;
                    }
                    $count = (int) $raw;
                    if ($count > 0) {
                        [$clean[$id], $value, $amount] = [$count, (string) $count, $count * $field['price']];
                    }
                    break;
                case 'text':
                    $text = trim((string) preg_replace('/[\s\p{C}]+/u', ' ', $raw));
                    if ($text === '') {
                        break;
                    }
                    if (mb_strlen($text) > $field['max']) {
                        $errors[$id] = "«{$field['label']}»: не більше {$field['max']} знаків.";
                        break;
                    }
                    if (!preg_match("/^[\p{L}\p{M}\p{N} .,!?&+\-'’ʼ№#]+$/u", $text)) {
                        $errors[$id] = "«{$field['label']}»: лише літери, цифри та прості знаки.";
                        break;
                    }
                    [$clean[$id], $value, $amount] = [$text, $text, mb_strlen(str_replace(' ', '', $text)) * $field['price']];
                    break;
            }
            if ($value !== null) {
                $lines[] = ['field' => $id, 'label' => $field['label'], 'value' => $value, 'amount' => $amount];
                $total += $amount;
            } elseif ($field['required'] && !isset($errors[$id])) {
                $errors[$id] = "Оберіть «{$field['label']}».";
            }
        }

        return new Quote($clean, $lines, $total, $errors);
    }

    /** @return list<array{id: string, label: string, note: string, price: int, layer: int, swatch: string}> */
    private static function choices(mixed $raw, string $label): array
    {
        $choices = [];
        foreach (is_array($raw) ? $raw : [] as $row) {
            $id = self::id($row['id'] ?? '');
            $name = trim((string) ($row['label'] ?? ''));
            if ($name === '' || isset($choices[$id])) {
                throw new InvalidArgumentException("«{$label}»: варіант без назви або з повторним кодом.");
            }
            $swatch = (string) ($row['swatch'] ?? '');
            $choices[$id] = [
                'id' => $id, 'label' => $name, 'note' => trim((string) ($row['note'] ?? '')),
                'price' => self::price($row['price'] ?? 0, $name), 'layer' => (int) ($row['layer'] ?? 0),
                'swatch' => preg_match('/^#[0-9a-f]{6}$/i', $swatch) ? $swatch : '',
            ];
        }
        if (count($choices) < 2) {
            throw new InvalidArgumentException("«{$label}»: потрібно щонайменше два варіанти.");
        }

        return array_values($choices);
    }

    private static function id(mixed $raw): string
    {
        $id = (string) $raw;
        if (!preg_match('/^[a-z][a-z0-9_-]{0,30}$/', $id)) {
            throw new InvalidArgumentException("Код «{$id}»: латинські літери, цифри та дефіс.");
        }

        return $id;
    }

    private static function price(mixed $raw, string $label): int
    {
        if (!is_numeric($raw) || $raw < 0 || $raw > self::MAX_PRICE) {
            throw new InvalidArgumentException("«{$label}»: неправильна ціна.");
        }

        return (int) $raw;
    }
}
