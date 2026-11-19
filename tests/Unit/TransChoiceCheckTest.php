<?php

declare(strict_types=1);

use Boquizo\PHPStanCodeLimits\Checks\TransChoiceCheck;
use Boquizo\PHPStanCodeLimits\Checks\Violation;

/**
 * @return list<Violation>
 */
function transChoiceViolations(string $statement): array
{
    return scan(new TransChoiceCheck, 'x.php', "<?php\n{$statement}\n");
}

const TRANS_CHOICE_MULTILINE = <<<'PHP'
$a = trans_choice(
    'messages.apples',
    $n,
    ['count' => $n],
);
PHP;

test('the rule id is transChoice', function (): void {
    expect(new TransChoiceCheck()->id())->toBe('transChoice');
});

test('a call with a replacement array on one line is reported', function (): void {
    $violations = transChoiceViolations("\$a = trans_choice('k', 2, ['count' => \$n]);");

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->rule)->toBe('transChoice')
        ->and($violations[0]->line)->toBe(2)
        ->and($violations[0]->message)->toBe(
            'trans_choice(): write one argument per line with a trailing comma when passing a replacement array.',
        );
});

test('a call already written one argument per line is fine', function (): void {
    expect(transChoiceViolations(TRANS_CHOICE_MULTILINE))->toBe([]);
});

test('calls without a replacement array are not covered', function (): void {
    expect(transChoiceViolations("\$a = trans_choice('k', 2);"))->toBe([])
        ->and(transChoiceViolations("\$a = trans_choice('k', 2, \$replace);"))->toBe([])
        ->and(transChoiceViolations("\$a = trans_choice('k', 2, locale: 'es');"))->toBe([])
        ->and(transChoiceViolations("\$a = trans_choice('k', ...\$args);"))->toBe([])
        ->and(transChoiceViolations('$a = trans_choice(...);'))->toBe([]);
});

test('the layout of a call with a replacement array must be one argument per line', function (string $statement): void {
    expect(transChoiceViolations($statement))->toHaveCount(1);
})->with([
    'no trailing comma' => "\$a = trans_choice(\n    'k',\n    2,\n    ['count' => \$n]\n);",
    'first argument on the call line' => "\$a = trans_choice('k',\n    2,\n    ['count' => \$n],\n);",
    'two arguments on a line' => "\$a = trans_choice(\n    'k', 2,\n    ['count' => \$n],\n);",
    'closing parenthesis after the last argument' => "\$a = trans_choice(\n    'k',\n    2,\n    ['count' => \$n],);",
]);

test('a multiline array does not make the call count as one per line', function (): void {
    $code = "\$a = trans_choice('k', 2, [\n    'count' => \$n,\n]);";

    expect(transChoiceViolations($code))->toHaveCount(1);
});

test('named arguments are covered, in any order and with a trailing locale', function (): void {
    $named = "\$a = trans_choice(key: 'k', number: 2, replace: ['count' => \$n]);";
    $reordered = "\$a = trans_choice(replace: ['count' => \$n], key: 'k', number: 2);";
    $locale = "\$a = trans_choice('k', 2, ['count' => \$n], 'es');";
    $multiline = "\$a = trans_choice(\n    key: 'k',\n    number: 2,\n    replace: ['count' => \$n],\n);";

    expect(transChoiceViolations($named))->toHaveCount(1)
        ->and(transChoiceViolations($reordered))->toHaveCount(1)
        ->and(transChoiceViolations($locale))->toHaveCount(1)
        ->and(transChoiceViolations($multiline))->toBe([]);
});

test('nested calls are checked on their own', function (): void {
    $inner = "\$a = foo(\n    trans_choice('k', 2, ['count' => \$n]),\n);";
    $outer = "\$a = trans_choice('k', 2, ['count' => count(\$items)]);";
    $both = "\$a = trans_choice(\n    'k',\n    2,\n    [\n        'x' => trans_choice('j', 1, ['count' => 1]),\n    ],\n);";

    expect(transChoiceViolations($inner))->toHaveCount(1)
        ->and(transChoiceViolations($outer))->toHaveCount(1)
        ->and(transChoiceViolations($both))->toHaveCount(1);
});

test('a leading backslash and any case are covered', function (): void {
    expect(transChoiceViolations("\$a = \\trans_choice('k', 2, ['c' => 1]);"))->toHaveCount(1)
        ->and(transChoiceViolations("\$a = TRANS_CHOICE('k', 2, ['c' => 1]);"))->toHaveCount(1);
});

test('methods and other functions named alike are not covered', function (): void {
    expect(transChoiceViolations("\$a = \$this->trans_choice('k', 2, ['c' => 1]);"))->toBe([])
        ->and(transChoiceViolations("\$a = Lang::trans_choice('k', 2, ['c' => 1]);"))->toBe([])
        ->and(transChoiceViolations("\$a = trans_choices('k', 2, ['c' => 1]);"))->toBe([])
        ->and(transChoiceViolations("\$a = trans('k', ['c' => 1]);"))->toBe([]);
});
