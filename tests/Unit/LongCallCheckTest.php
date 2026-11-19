<?php

declare(strict_types=1);

use Boquizo\PHPStanCodeLimits\Checks\LongCallCheck;
use Boquizo\PHPStanCodeLimits\Checks\Violation;

const LONG_CALL_FUNCTIONS = ['sprintf', '__', 'trans', 'trans_choice'];

/**
 * @param  list<string>  $functions
 * @return list<Violation>
 */
function longCallViolations(string $code, array $functions = LONG_CALL_FUNCTIONS, int $limit = 80): array
{
    return scan(new LongCallCheck($functions, $limit), 'x.php', "<?php\n{$code}\n");
}

/**
 * A one line `sprintf()` statement of exactly $length characters.
 */
function longCallOfLength(int $length): string
{
    $base = mb_strlen("\$x = sprintf('', \$b);");

    return "\$x = sprintf('".str_repeat('x', $length - $base)."', \$b);";
}

test('the rule id is longCall', function (): void {
    expect(new LongCallCheck(LONG_CALL_FUNCTIONS)->id())->toBe('longCall');
});

test('a line of exactly 80 characters is fine, 81 is reported', function (): void {
    $violations = longCallViolations(longCallOfLength(81));

    expect(longCallViolations(longCallOfLength(80)))->toBe([])
        ->and($violations)->toHaveCount(1)
        ->and($violations[0]->rule)->toBe('longCall')
        ->and($violations[0]->line)->toBe(2)
        ->and($violations[0]->message)->toBe(
            'sprintf(): the line is longer than 80 characters, write one argument per line with a trailing comma.',
        );
});

test('the indentation and what follows the call count', function (): void {
    $argument = "sprintf('Order %d is %s, not pending.', \$lockedOrder->id, \$lockedOrder->status->value)";
    $code = "throw_unless(\n    \$a,\n    RuntimeException::class,\n    {$argument},\n);";

    $violations = longCallViolations($code);

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->line)->toBe(5);
});

test('a call that fits stays on one line, and a long one already on several lines is not covered', function (): void {
    expect(longCallViolations("\$x = sprintf('%s %s', \$a, \$b);"))->toBe([])
        ->and(longCallViolations("\$x = sprintf(\n    '".str_repeat('x', 90)."',\n    \$b,\n);"))->toBe([]);
});

test('a call with one argument is not covered', function (): void {
    expect(longCallViolations("\$x = __('".str_repeat('x', 90)."');"))->toBe([]);
});

test('every listed function is covered, in any case and with a leading backslash', function (string $name): void {
    $code = "\$x = {$name}('".str_repeat('x', 80)."', \$b);";

    expect(longCallViolations($code))->toHaveCount(1);
})->with(['sprintf', '__', 'trans', '\sprintf', 'SPRINTF', 'trans_choice']);

test('methods, other functions and unlisted names are not covered', function (string $code): void {
    expect(longCallViolations($code))->toBe([]);
})->with([
    'method' => "\$x = \$this->sprintf('".'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'."', \$b);",
    'static method' => "\$x = Str::sprintf('".'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'."', \$b);",
    'another function' => "\$x = vsprintf('".'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'."', \$b);",
    'first-class callable' => '$x = sprintf(...);',
]);

test('named arguments, spread and replacement arrays count as arguments', function (string $code): void {
    expect(longCallViolations($code))->toHaveCount(1);
})->with([
    'named' => "\$x = __(key: 'some.translation.key.that.is.long', replace: ['count' => \$numberOfItems, 'x' => 1]);",
    'spread' => "\$x = sprintf('Some long format string that goes past the limit: %s %s', ...\$arguments);",
    'array' => "\$x = __('some.translation.key.that.is.long', ['count' => \$numberOfItems, 'name' => \$n]);",
]);

test('only the outermost call of a line is reported', function (): void {
    $code = "\$x = sprintf('First long format string: %s', sprintf('Second long format: %s %s', \$a, \$b));";

    expect(longCallViolations($code))->toHaveCount(1);
});

test('the inner call is checked once the outer one is written on several lines', function (): void {
    $code = "\$x = sprintf(\n    'Outer',\n    sprintf('Inner long format string that is longer than the limit: %s', \$a, \$b),\n);";

    $violations = longCallViolations($code);

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->line)->toBe(4);
});

test('a call inside a one line throw is left to the throw check', function (): void {
    $code = "throw_if(\$a > 1, RuntimeException::class, sprintf('A long message that goes past the limit: %s', \$b));";

    expect(longCallViolations($code))->toBe([]);
});

test('trans_choice with a replacement array is left to its own check', function (): void {
    $withArray = "\$x = trans_choice('some.translation.key.that.is.long', \$count, ['count' => \$numberOfItems]);";
    $withoutArray = "\$x = trans_choice('some.translation.key.that.is.long.enough.to.pass.the.limit', \$numberOfItems);";

    expect(longCallViolations($withArray))->toBe([])
        ->and(longCallViolations($withoutArray))->toHaveCount(1);
});

test('the function list and the limit are configurable', function (): void {
    $code = "\$x = sprintf('".str_repeat('x', 80)."', \$b);\n\$y = foo('".str_repeat('x', 80)."', \$b);";

    expect(longCallViolations($code, ['Foo']))->toHaveCount(1)
        ->and(longCallViolations($code, ['foo'])[0]->line)->toBe(3)
        ->and(longCallViolations($code, LONG_CALL_FUNCTIONS, 200))->toBe([])
        ->and(longCallViolations($code, []))->toBe([]);
});
