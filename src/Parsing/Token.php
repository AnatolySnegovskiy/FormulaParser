<?php

declare(strict_types=1);

namespace CarrionGrow\FormulaParser\Parsing;

/** @internal */
final class Token
{
    public const NUMBER = 'number';
    public const IDENTIFIER = 'identifier';
    public const SYMBOL = 'symbol';
    public const END = 'end';

    public function __construct(
        public string $type,
        public string $value,
        public int $offset
    ) {
    }
}
