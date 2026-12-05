<?php

declare(strict_types=1);

namespace CarrionGrow\FormulaParser\Parsing;

use CarrionGrow\FormulaParser\Exceptions\FormulaParserException;
use CarrionGrow\FormulaParser\ExpressionNode;
use CarrionGrow\FormulaParser\Functions\FunctionRegistry;
use CarrionGrow\FormulaParser\Functions\Multiply;

/** @internal */
final class ExpressionParser
{
    // [left binding power, right binding power]. Equal powers make ^ right-associative.
    private const INFIX_POWER = [
        '+' => [10, 11],
        '-' => [10, 11],
        '*' => [20, 21],
        '/' => [20, 21],
        '^' => [40, 40],
    ];

    // A leading sign binds less tightly than exponentiation, but more tightly than multiplication.
    private const PREFIX_POWER = 30;

    private int $position = 0;

    /** @var array<string, ExpressionNode> */
    private array $variables = [];

    /** @param non-empty-list<Token> $tokens */
    public function __construct(private array $tokens)
    {
    }

    /**
     * @throws FormulaParserException
     */
    public function parse(): ExpressionNode
    {
        if ($this->current()->type === Token::END) {
            throw new FormulaParserException('Empty Formula');
        }

        $root = $this->parseExpression(0);
        $next = $this->current();
        if ($next->type !== Token::END) {
            throw $this->unexpected($next, 'end of formula');
        }

        return $root;
    }

    /** @return array<string, ExpressionNode> */
    public function getVariableNodes(): array
    {
        return $this->variables;
    }

    /**
     * @throws FormulaParserException
     */
    private function parseExpression(int $minimumPower): ExpressionNode
    {
        $left = $this->parseOperand();

        while (($power = self::INFIX_POWER[$this->current()->value] ?? null) !== null && $power[0] >= $minimumPower) {
            $operator = $this->take()->value;
            $right = $this->parseExpression($power[1]);
            $left = ExpressionNode::createFromOperands($left, FunctionRegistry::create($operator), $right);
        }

        return $left;
    }

    /**
     * @throws FormulaParserException
     */
    private function parseOperand(): ExpressionNode
    {
        $token = $this->take();

        if ($token->type === Token::NUMBER) {
            return ExpressionNode::createFromNumber((float) $token->value);
        }

        if ($token->type === Token::IDENTIFIER) {
            return $this->parseIdentifier($token);
        }

        if ($token->value === '(') {
            return $this->parseGroup();
        }

        if ($token->value === '+' || $token->value === '-') {
            $operand = $this->parseExpression(self::PREFIX_POWER);
            if ($token->value === '+') {
                return $operand;
            }

            // Keep unary signs compatible with the existing binary expression node API.
            return ExpressionNode::createFromOperands(
                ExpressionNode::createFromNumber(-1.0),
                new Multiply('*'),
                $operand
            );
        }

        throw $this->unexpected($token, 'an operand');
    }

    /**
     * @throws FormulaParserException
     */
    private function parseIdentifier(Token $token): ExpressionNode
    {
        $name = $token->value;
        if ($this->current()->value === '(') {
            $functionName = strtolower($name);
            if (!isset(FunctionRegistry::$map[$functionName])) {
                throw new FormulaParserException('Unknown function: ' . $name . ' at byte ' . $token->offset);
            }

            $this->take();
            $argument = $this->parseGroup();

            return ExpressionNode::createFromOperands(
                $argument,
                FunctionRegistry::create($functionName),
                ExpressionNode::createFromNumber(1.0)
            );
        }

        if ($name === 'pi') {
            return ExpressionNode::createFromNumber(M_PI);
        }

        return $this->variables[$name] ??= ExpressionNode::createFromNumber(0.0);
    }

    /**
     * @throws FormulaParserException
     */
    private function parseGroup(): ExpressionNode
    {
        $expression = $this->parseExpression(0);
        $closing = $this->take();

        if ($closing->value !== ')') {
            throw $this->unexpected($closing, '")"');
        }

        return $expression;
    }

    private function current(): Token
    {
        return $this->tokens[$this->position];
    }

    private function take(): Token
    {
        $token = $this->current();
        if ($token->type !== Token::END) {
            $this->position++;
        }

        return $token;
    }

    private function unexpected(Token $token, string $expected): FormulaParserException
    {
        $found = $token->type === Token::END ? 'end of formula' : '"' . $token->value . '"';

        return new FormulaParserException('Expected ' . $expected . ', found ' . $found . ' at byte ' . $token->offset);
    }
}
