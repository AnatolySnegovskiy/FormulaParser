<?php

declare(strict_types=1);

namespace CarrionGrow\FormulaParser\Test;

use CarrionGrow\FormulaParser\Exceptions\FormulaParserException;
use CarrionGrow\FormulaParser\FormulaParser;
use PHPUnit\Framework\TestCase;

final class CompiledFormulaTest extends TestCase
{
    public function testRepeatedEvaluationsUseOnlyTheirOwnInputs(): void
    {
        $formula = FormulaParser::compile('price * quantity + 10');

        self::assertSame(40.0, $formula->evaluate(['price' => 7.5, 'quantity' => 4]));

        try {
            $formula->evaluate(['price' => 3]);
            self::fail('Missing quantity must not be reused from the previous evaluation.');
        } catch (FormulaParserException $exception) {
            self::assertSame('Missing variable: quantity', $exception->getMessage());
        }

        self::assertSame(10.0, $formula->evaluate(['price' => 0, 'quantity' => 10]));
        self::assertSame(26.0, $formula->evaluate(['price' => '8', 'quantity' => 2, 'other' => null]));
    }

    public function testRejectsNonNumericValues(): void
    {
        $this->expectException(FormulaParserException::class);
        $this->expectExceptionMessage('Non-numeric value for variable: quantity');

        FormulaParser::compile('quantity + 1')->evaluate(['quantity' => null]);
    }

    public function testHandlesConstantsAndFunctionsWithoutInputs(): void
    {
        self::assertSame(7.0, FormulaParser::compile('sqrt(16) + 3')->evaluate());
    }

    public function testCanUseAVariableMoreThanOnce(): void
    {
        $formula = FormulaParser::compile('x + x');
        self::assertSame(10.0, $formula->evaluate(['x' => 5]));
        self::assertSame(4.0, $formula->evaluate(['x' => 2]));
    }

    public function testCompiledFormulasAndLegacyParserAreIndependent(): void
    {
        $parser = new FormulaParser();
        $parser->setFormula('x + 4');
        $parser->setVariables(['x' => 2]);

        $double = FormulaParser::compile('x * 2');
        $square = FormulaParser::compile('x * x');

        self::assertSame(10.0, $double->evaluate(['x' => 5]));
        self::assertSame(9.0, $square->evaluate(['x' => 3]));
        self::assertSame(6.0, $parser->calculate());
    }
}
