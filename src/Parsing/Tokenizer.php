<?php

declare(strict_types=1);

namespace CarrionGrow\FormulaParser\Parsing;

use CarrionGrow\FormulaParser\Exceptions\FormulaParserException;

/** @internal */
final class Tokenizer
{
    private const PATTERN = '~\G(?:(?<space>\s+)'
        . '|(?<number>(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(?:[eE][+-]?[0-9]+)?)(?![A-Za-z0-9_.])'
        . '|(?<identifier>[A-Za-z0-9_.]+)|(?<symbol>[-+*/^()]))~';

    /**
     * @return non-empty-list<Token>
     * @throws FormulaParserException
     */
    public function tokenize(string $formula): array
    {
        $tokens = [];
        $length = strlen($formula);
        $offset = 0;

        while ($offset < $length) {
            if (preg_match(self::PATTERN, $formula, $matches, PREG_UNMATCHED_AS_NULL, $offset) !== 1) {
                throw new FormulaParserException('Unexpected character at byte ' . $offset);
            }

            /** @var array{0: string, space: ?string, number: ?string, identifier: ?string, symbol: ?string} $matches */
            if ($matches['space'] === null) {
                if ($matches['number'] !== null) {
                    $type = Token::NUMBER;
                } elseif ($matches['identifier'] !== null) {
                    if (preg_match('/\A[0-9.]+\z/', $matches['identifier']) === 1) {
                        throw new FormulaParserException('Invalid numeric literal at byte ' . $offset);
                    }

                    $type = Token::IDENTIFIER;
                } else {
                    $type = Token::SYMBOL;
                }

                $tokens[] = new Token($type, $matches[0], $offset);
            }

            $offset += strlen($matches[0]);
        }

        $tokens[] = new Token(Token::END, '', $length);

        return $tokens;
    }
}
