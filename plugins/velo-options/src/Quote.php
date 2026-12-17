<?php

namespace Velo\Options;

/** Result of pricing a customer's selection. Amounts are in kopecks. */
final readonly class Quote
{
    /**
     * @param array<string,int|string> $input cleaned selection, only visible fields
     * @param list<array{field: string, label: string, value: string, amount: int}> $lines
     * @param array<string,string> $errors field id => message
     */
    public function __construct(public array $input, public array $lines, public int $total, public array $errors)
    {
    }
}
