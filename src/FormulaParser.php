<?php

declare(strict_types=1);

namespace CarrionGrow\FormulaParser;

use CarrionGrow\FormulaParser\Exceptions\FormulaParserException;
use CarrionGrow\FormulaParser\Parsing\ExpressionParser;
use CarrionGrow\FormulaParser\Parsing\Tokenizer;

class FormulaParser
{
    /** @var array<string, ExpressionNode> */
    private array $variableNodes = [];

    private ?ExpressionNode $lastNode = null;

    public function getConfig(): Config
    {
        return Config::getInstance();
    }

    /**
     * @throws FormulaParserException
     */
    public function setFormula(string $formula): void
    {
        [$this->lastNode, $this->variableNodes] = self::parse($formula);
    }

    /**
     * Parse an expression once for independent evaluations.
     *
     * @throws FormulaParserException
     */
    public static function compile(string $formula): CompiledFormula
    {
        [$root, $variables] = self::parse($formula);

        return new CompiledFormula($root, $variables);
    }

    public function setVariables(array $variables): void
    {
        foreach ($this->variableNodes as $key => $variable) {
            if (isset($variables[$key])) {
                $variable->setResult((float) $variables[$key]);
            }
        }
    }

    /**
     * @throws FormulaParserException
     */
    public function calculate(): float
    {
        if ($this->lastNode === null) {
            throw new FormulaParserException('Formula is not set');
        }

        return $this->lastNode->getResult();
    }

    /**
     * @return array{ExpressionNode, array<string, ExpressionNode>}
     * @throws FormulaParserException
     */
    private static function parse(string $formula): array
    {
        $parser = new ExpressionParser((new Tokenizer())->tokenize($formula));
        $root = $parser->parse();

        return [$root, $parser->getVariableNodes()];
    }
}
