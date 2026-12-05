# Formula Parser

Parse arithmetic expressions once and evaluate them repeatedly with different
variable values.

## Installation

The library requires PHP 8.0 or later within the PHP 8 series. Use a
[PHP release that still receives security updates](https://www.php.net/supported-versions.php)
in production; PHP 8.0 and 8.1 are kept for legacy compatibility.

```sh
composer require carriongrow/formula_parser
```

## Usage

```php
use CarrionGrow\FormulaParser\FormulaParser;

$parser = new FormulaParser();
$parser->setFormula('price * quantity + 10');

$parser->setVariables(['price' => 7.5, 'quantity' => 4]);
echo $parser->calculate(); // 40

$parser->setVariables(['price' => 7.5, 'quantity' => 2]);
echo $parser->calculate(); // 25
```

The parser supports arithmetic operators `+`, `-`, `*`, `/`, and `^`,
parentheses, the constant `pi`, and the functions `abs`, `cos`, `exp`,
`log`, `sin`, `sqrt`, and `tan`. Trigonometric functions take degrees.
Variable names can contain ASCII letters, digits, underscores, and dots.

## Development

```sh
composer install
composer test
composer lint
```

CI runs the tests on PHP 8.0–8.6 and runs Psalm separately.
