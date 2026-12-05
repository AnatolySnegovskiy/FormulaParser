<?php

declare(strict_types=1);

namespace CarrionGrow\FormulaParser\Test;

use CarrionGrow\FormulaParser\Exceptions\FormulaParserException;
use CarrionGrow\FormulaParser\FormulaParser;
use PHPUnit\Framework\TestCase;

final class TokenizedFormulaTest extends TestCase
{
    public function testPriorityAndAssociativity(): void
    {
        $cases = [
            '2 + 3 ^ 2 * 2' => 20.0,
            '2 ^ 3 ^ 2' => 512.0,
            '(2 ^ 3) ^ 2' => 64.0,
            '20 / 5 / 2' => 2.0,
            '10 - 3 - 2' => 5.0,
            '-2 ^ 2' => -4.0,
            '(-2) ^ 2' => 4.0,
            '2 ^ -3' => 0.125,
            '2 * -3' => -6.0,
            '2 + +3' => 5.0,
        ];

        foreach ($cases as $formula => $expected) {
            self::assertSame($expected, FormulaParser::compile($formula)->evaluate(), $formula);
        }
    }

    public function testNestedGroupsAndFunctionCalls(): void
    {
        self::assertSame(20.0, FormulaParser::compile('((2 + 3) * 4)')->evaluate());
        self::assertSame(24.0, FormulaParser::compile('sqrt(abs(-16)) + ((2 + 3) * 4)')->evaluate());

        $formula = FormulaParser::compile('abs(-x) + sqrt(y)');
        self::assertSame(7.0, $formula->evaluate(['x' => 3, 'y' => 16]));
        self::assertSame(4.0, $formula->evaluate(['x' => -1, 'y' => 9]));
    }

    public function testDecimalsExponentsAndCompleteIdentifiers(): void
    {
        $formula = FormulaParser::compile(" \t .5 + 2. + 1e-3 + 1E+2 + pilot + x.y + _gross + pi \n");
        $actual = $formula->evaluate(['pilot' => 2, 'x.y' => 3, '_gross' => 4]);

        self::assertEqualsWithDelta(111.501 + M_PI, $actual, 1e-12);
    }

    public function testRejectsMalformedExpressionsWithPositions(): void
    {
        $cases = [
            '2 + @3' => 'Unexpected character at byte 4',
            '1.2.3' => 'Invalid numeric literal at byte 0',
            '2 + 1.2.3' => 'Invalid numeric literal at byte 4',
            '.' => 'Invalid numeric literal at byte 0',
            '2 3' => 'Expected end of formula, found "3" at byte 2',
            '2)' => 'Expected end of formula, found ")" at byte 1',
            '(2 + 3' => 'Expected ")", found end of formula at byte 6',
            'sqrt()' => 'Expected an operand, found ")" at byte 5',
            'unknown(1)' => 'Unknown function: unknown at byte 0',
        ];

        foreach ($cases as $formula => $message) {
            try {
                FormulaParser::compile($formula);
                self::fail('Expected a syntax error for ' . $formula);
            } catch (FormulaParserException $exception) {
                self::assertSame($message, $exception->getMessage(), $formula);
            }
        }
    }

    public function testSetFormulaRejectsMalformedDecimalWithoutReplacingTheActiveFormula(): void
    {
        $parser = new FormulaParser();
        $parser->setFormula('.5 + 2. + x.y');
        $parser->setVariables(['x.y' => 2]);
        self::assertSame(4.5, $parser->calculate());

        try {
            $parser->setFormula('2 + 1.2.3');
            self::fail('Expected a syntax error.');
        } catch (FormulaParserException $exception) {
            self::assertSame('Invalid numeric literal at byte 4', $exception->getMessage());
        }

        self::assertSame(4.5, $parser->calculate());
    }

    public function testReplacingAFormulaDoesNotReuseBindingsOrClobberItOnError(): void
    {
        $parser = new FormulaParser();
        $parser->setFormula('x + 4');
        $parser->setVariables(['x' => 2]);
        self::assertSame(6.0, $parser->calculate());

        try {
            $parser->setFormula('y *');
            self::fail('Expected a syntax error.');
        } catch (FormulaParserException $exception) {
            self::assertSame('Expected an operand, found end of formula at byte 3', $exception->getMessage());
        }

        self::assertSame(6.0, $parser->calculate());

        $parser->setFormula('x');
        self::assertSame(0.0, $parser->calculate());
        $parser->setVariables(['x' => 8]);
        self::assertSame(8.0, $parser->calculate());
    }
}
