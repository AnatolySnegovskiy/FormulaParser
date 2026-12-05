# FormulaParser

[![CI](https://github.com/AnatolySnegovskiy/FormulaParser/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/AnatolySnegovskiy/FormulaParser/actions/workflows/ci.yml?query=branch%3Amaster)
[![Latest stable release on Packagist](https://img.shields.io/packagist/v/carriongrow/formula_parser)](https://packagist.org/packages/carriongrow/formula_parser)
[![PHP 8.0+ on master](https://img.shields.io/badge/master-PHP%208.0%2B-777bb4)](composer.json)
[![MIT licence](https://img.shields.io/badge/licence-MIT-blue)](LICENSE)

A dependency-free PHP library for evaluating arithmetic expressions. Parse a
formula once, then supply different variable values without parsing it again.

## Installation

Install the current PHP 8 branch from [Packagist](https://packagist.org/packages/carriongrow/formula_parser):

```sh
composer require carriongrow/formula_parser:dev-master
```

`dev-master` is a development branch, not a tagged release. For the latest
tagged stable package, use `composer require carriongrow/formula_parser`.
The stable badge describes the published tag, not the branch documented here.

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

| Expression feature | Supported values |
| --- | --- |
| Arithmetic operators | `+`, `-`, `*`, `/`, `^` |
| Grouping and constants | Parentheses, `pi` |
| Functions | `abs`, `cos`, `exp`, `log`, `sin`, `sqrt`, `tan` |
| Variables | Names can contain ASCII letters, digits, underscores, and dots |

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
