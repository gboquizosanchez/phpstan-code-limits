<?php

declare(strict_types=1);

use Boquizo\PHPStanCodeLimits\Checks\ArraySpreadCheck;
use Boquizo\PHPStanCodeLimits\Checks\Violation;

/**
 * @return list<Violation>
 */
function spreadViolations(string $code): array
{
    return scan(new ArraySpreadCheck, 'x.php', "<?php\n{$code}\n");
}

test('the rule id is arraySpread', function (): void {
    expect(new ArraySpreadCheck()->id())->toBe('arraySpread');
});

test('an array with a spread on one line is reported at its line', function (): void {
    $violations = spreadViolations('$a = [...$words, ...self::expand($group)];');

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->rule)->toBe('arraySpread')
        ->and($violations[0]->line)->toBe(2)
        ->and($violations[0]->message)->toBe(
            'an array with a spread is written one item per line with a trailing comma.',
        );
});

test('an array with a spread written one item per line is fine', function (): void {
    $code = "\$a = [\n    ...\$words,\n    ...self::expand(\$group),\n];";

    expect(spreadViolations($code))->toBe([]);
});

test('the layout must be one item per line with a trailing comma', function (string $code): void {
    expect(spreadViolations($code))->toHaveCount(1);
})->with([
    'no trailing comma' => "\$a = [\n    ...\$a,\n    ...\$b\n];",
    'first item on the bracket line' => "\$a = [...\$a,\n    ...\$b,\n];",
    'two items on a line' => "\$a = [\n    ...\$a, ...\$b,\n];",
    'closing bracket after the last item' => "\$a = [\n    ...\$a,\n    ...\$b,];",
    'spread first' => '$a = [...$a, 1];',
    'spread last' => '$a = [1, 2, ...$a];',
    'spread in the middle' => '$a = [1, ...$a, 2];',
    'long syntax' => '$a = array(...$a, ...$b);',
    'keyed items' => "\$a = [...\$a, 'k' => 1];",
]);

test('long syntax written one item per line is fine', function (): void {
    expect(spreadViolations("\$a = array(\n    ...\$a,\n    1,\n);"))->toBe([]);
});

test('arrays without a spread are free', function (): void {
    expect(spreadViolations('$a = [1, 2, 3];'))->toBe([])
        ->and(spreadViolations("\$a = ['a' => 1, 'b' => 2];"))->toBe([])
        ->and(spreadViolations('$a = [];'))->toBe([]);
});

test('a single item is not covered, and neither is a spread in a call', function (): void {
    expect(spreadViolations('$a = [...$words];'))->toBe([])
        ->and(spreadViolations('foo(...$words, ...$more);'))->toBe([])
        ->and(spreadViolations('$a = foo(...$args);'))->toBe([]);
});

test('destructuring is not covered', function (): void {
    expect(spreadViolations('[$a, , $b] = $items;'))->toBe([]);
});

test('nested arrays are checked on their own', function (): void {
    $code = "\$a = [\n    'x' => [...\$a, ...\$b],\n    1,\n];";

    $violations = spreadViolations($code);

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->line)->toBe(3);
});
