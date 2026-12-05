<?php

declare(strict_types=1);

namespace CarrionGrow\FormulaParser;

use CarrionGrow\FormulaParser\Exceptions\FormulaParserException;

final class CompiledFormula
{
    /** @var array<int, string> */
    private array $variableNames = [];

    /**
     * @internal Construct via FormulaParser::compile().
     *
     * @param array<string, ExpressionNode> $variableNodes
     */
    public function __construct(private ExpressionNode $root, array $variableNodes)
    {
        foreach ($variableNodes as $name => $node) {
            $this->variableNames[spl_object_id($node)] = $name;
        }
    }

    /**
     * @param array<string, mixed> $variables
     * @throws FormulaParserException
     */
    public function evaluate(array $variables = []): float
    {
        $values = [];
        foreach ($this->variableNames as $id => $name) {
            if (!array_key_exists($name, $variables)) {
                throw new FormulaParserException('Missing variable: ' . $name);
            }

            $value = $variables[$name];
            if (!is_numeric($value)) {
                throw new FormulaParserException('Non-numeric value for variable: ' . $name);
            }

            $values[$id] = (float) $value;
        }

        return $this->evaluateNode($this->root, $values);
    }

    /**
     * @param array<int, float> $values
     */
    private function evaluateNode(ExpressionNode $node, array $values): float
    {
        $id = spl_object_id($node);
        if (isset($values[$id])) {
            return $values[$id];
        }

        $operation = $node->getOperation();
        $left = $node->getLeftNode();
        $right = $node->getRightNode();

        if ($operation === null || $left === null || $right === null) {
            return $node->getResult();
        }

        return $operation->calculate(
            $this->evaluateNode($left, $values),
            $this->evaluateNode($right, $values)
        );
    }
}
