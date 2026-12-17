<?php

use Velo\Options\OptionSet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OptionSetTest extends TestCase
{
    /** @return iterable<string,array{array<mixed>,array<mixed>}> */
    public static function cases(): iterable
    {
        $file = json_decode((string) file_get_contents(__DIR__ . '/cases.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($file['cases'] as $case) {
            yield $case['title'] => [$file['fields'], $case];
        }
    }

    #[DataProvider('cases')]
    public function testSharedCases(array $fields, array $case): void
    {
        $quote = OptionSet::fromArray($fields)->quote($case['input']);
        self::assertSame($case['clean'], $quote->input);
        self::assertSame($case['total'], $quote->total);
        self::assertSame($case['invalid'], array_keys($quote->errors));
        self::assertSame($case['total'], array_sum(array_column($quote->lines, 'amount')));
    }

    /** @return iterable<string,array{array<mixed>}> */
    public static function broken(): iterable
    {
        $toggle = ['id' => 'a', 'type' => 'toggle', 'label' => 'А', 'price' => 100];
        yield 'same id twice' => [[$toggle, $toggle]];
        yield 'no label' => [[['label' => ' '] + $toggle]];
        yield 'bad id' => [[['id' => 'A b'] + $toggle]];
        yield 'unknown type' => [[['type' => 'date'] + $toggle]];
        yield 'negative price' => [[['price' => -1] + $toggle]];
        yield 'one choice' => [[['id' => 'c', 'type' => 'choice', 'label' => 'В', 'choices' => [['id' => 'x', 'label' => 'X']]]]];
        yield 'condition on itself' => [[['when' => ['field' => 'a', 'value' => '1']] + $toggle]];
        yield 'condition on a later option' => [[['id' => 'b', 'when' => ['field' => 'a', 'value' => '1']] + $toggle, $toggle]];
        yield 'condition on a missing value' => [[$toggle, ['id' => 'b', 'when' => ['field' => 'a', 'value' => '2']] + $toggle]];
    }

    #[DataProvider('broken')]
    public function testBrokenSettingsAreRefused(array $fields): void
    {
        $this->expectException(InvalidArgumentException::class);
        OptionSet::fromArray($fields);
    }

    public function testArraysFromTheRequestAreNotAccepted(): void
    {
        $set = OptionSet::fromArray([['id' => 'name', 'type' => 'text', 'label' => 'Напис', 'price' => 100, 'max' => 5]]);
        self::assertSame([], $set->quote(['name' => ['x']])->input);
    }
}
