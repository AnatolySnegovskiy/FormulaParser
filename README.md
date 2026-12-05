# FormulaParser

[![CI](https://github.com/AnatolySnegovskiy/FormulaParser/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/AnatolySnegovskiy/FormulaParser/actions/workflows/ci.yml?query=branch%3Amaster)
[![Latest stable release on Packagist](https://img.shields.io/packagist/v/carriongrow/formula_parser)](https://packagist.org/packages/carriongrow/formula_parser)
[![PHP 8.0+ on master](https://img.shields.io/badge/master-PHP%208.0%2B-777bb4)](composer.json)
[![MIT licence](https://img.shields.io/badge/licence-MIT-blue)](LICENSE)

A dependency-free PHP library for evaluating arithmetic expressions. Parse a
formula once, then supply different variable values without parsing it again.

## Installation

Install the stable package from [Packagist](https://packagist.org/packages/carriongrow/formula_parser):

```sh
composer require carriongrow/formula_parser:^3.0
```

Upgrading from 2.x? Review the [behavior changes](#operator-precedence-and-input-errors)
for existing formulas. Stay on `^2.0` if you need the previous behavior.

To try unreleased changes, opt into `carriongrow/formula_parser:dev-master`
instead. The version badge shows the latest stable tag.

The current branch supports PHP 8.0–8.6. PHP 8.0 and 8.1 are tested for legacy
compatibility; choose a [maintained PHP version](https://www.php.net/supported-versions.php)
for production.

## Quick start

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use CarrionGrow\FormulaParser\FormulaParser;

$parser = new FormulaParser();
$parser->setFormula('2 + 3 * 4');

echo $parser->calculate(); // 14
```

### Reuse a formula with different values

```php
<?php

require __DIR__ . '/vendor/autoload.php';

use CarrionGrow\FormulaParser\FormulaParser;

$parser = new FormulaParser();
$parser->setFormula('price * quantity + 10');

$parser->setVariables(['price' => 7.5, 'quantity' => 4]);
echo $parser->calculate(), PHP_EOL; // 40

$parser->setVariables(['price' => 7.5, 'quantity' => 2]);
echo $parser->calculate(), PHP_EOL; // 25
```

### Evaluate with independent inputs

Available since v3.0.0, `compile()` builds the expression tree once. Each
`evaluate()` call supplies its own values.

```php
<?php

use CarrionGrow\FormulaParser\FormulaParser;

require __DIR__ . '/vendor/autoload.php';

$quote = FormulaParser::compile('price * quantity + 10');

echo $quote->evaluate(['price' => 7.5, 'quantity' => 4]), PHP_EOL; // 40
echo $quote->evaluate(['price' => 8, 'quantity' => 2]), PHP_EOL;   // 26
```

Each call must provide a numeric value for every variable in the formula.
A missing or non-numeric value throws `FormulaParserException`; no value is
reused from earlier calls. Numeric strings are accepted and extra keys are
ignored. Constant formulas can call `evaluate()` without an argument.
The legacy `setFormula()`, `setVariables()`, and `calculate()` methods remain
available. A successful `setFormula()` clears previous variable bindings.

| Expression feature | Supported values |
| --- | --- |
| Arithmetic operators | `+`, `-`, `*`, `/`, `^`, unary `+` and `-` |
| Numeric literals | Integers, decimals, and scientific notation |
| Grouping and constants | Parentheses, `pi` |
| Functions | `abs`, `cos`, `exp`, `log`, `sin`, `sqrt`, `tan` |
| Variables | Names can contain ASCII letters, digits, underscores, and dots |

### Operator precedence and input errors

From highest to lowest precedence: parentheses and function calls, powers
(`^`, right-associative), unary `+` and `-`, multiplication and division,
then addition and subtraction. Operators at the last two levels group left
to right. For example, `2^3^2` is `2^(3^2)` (512), `-2^2` is `-(2^2)`
(-4), and `(-2)^2` is 4.

Nested groups and functions are supported. The parser recognizes `pi` only
as a complete identifier, not as part of a variable name. Tokens made only of
digits and dots must be valid numbers: `.5` and `2.` are valid, but `1.2.3`
is rejected. Dotted variable names like `x.y` still work. Malformed input
throws `FormulaParserException` during `setFormula()` or `compile()`, with
a zero-based byte offset for syntax errors. A successful `setFormula()`
starts with fresh variables; call `setVariables()` again. An invalid
replacement leaves the preceding formula and values intact.

Compared with the legacy parser, ambiguous power expressions such as
`2^3^2` and `-2^2` can give different results; add explicit parentheses if
you relied on the old grouping. Inputs such as `1 +` or `2 + @3` are rejected
rather than partially evaluated.

Trigonometric functions take degrees. The result of `calculate()` is a
`float`; arithmetic uses PHP floating-point precision.

## Development

```sh
composer install
composer check
```

| Command | Check |
| --- | --- |
| `composer test` | PHPUnit tests |
| `composer lint` | PSR-12 style with PHP_CodeSniffer |
| `composer analyse` | Psalm at level 1, targeting PHP 8.0 |
| `composer check` | Tests, style, and static analysis |
| `XDEBUG_MODE=coverage composer test:coverage` | PHPUnit coverage report and 100% line coverage check |

Use PHP 8.4 to reproduce the full CI quality checks. Psalm has its own locked
tool dependencies so its runtime requirements do not limit installation or
testing of the library on other PHP versions. The coverage command needs
Xdebug and writes a Clover report to `coverage.xml`; the percentage is also
shown in the GitHub Actions run summary.

## Licence

[MIT](LICENSE).
