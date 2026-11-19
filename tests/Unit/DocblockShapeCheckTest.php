<?php

declare(strict_types=1);

use Boquizo\PHPStanCodeLimits\Checks\DocblockShapeCheck;
use Boquizo\PHPStanCodeLimits\Checks\Violation;

/**
 * @return list<Violation>
 */
function shapeViolations(string $docblock): array
{
    return scan(new DocblockShapeCheck, 'x.php', "<?php\n{$docblock}\nfunction f() {}\n");
}

test('the rule id is docblockShape', function (): void {
    expect(new DocblockShapeCheck()->id())->toBe('docblockShape');
});

test('a shape of more than three keys on one line is reported at its line', function (): void {
    $violations = shapeViolations("/**\n * @return array{a: int, b: string, c: int, d: int}\n */");

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->rule)->toBe('docblockShape')
        ->and($violations[0]->line)->toBe(3)
        ->and($violations[0]->message)->toBe('write the array shape one key per line with a trailing comma.');
});

test('a shape with one key per line and a trailing comma is fine', function (): void {
    $docblock = "/**\n * @return array{\n *     a: int,\n *     b: string,\n * }\n */";

    expect(shapeViolations($docblock))->toBe([]);
});

test('the layout of a shape must be one key per line', function (string $docblock): void {
    expect(shapeViolations($docblock))->toHaveCount(1);
})->with([
    'no trailing comma' => "/**\n * @return array{\n *     a: int,\n *     b: string\n * }\n */",
    'first key on the brace line' => "/**\n * @return array{a: int,\n *     b: string,\n * }\n */",
    'two keys on a line' => "/**\n * @return array{\n *     a: int, b: string,\n * }\n */",
    'closing brace after the last key' => "/**\n * @return array{\n *     a: int,\n *     b: string,}\n */",
    'four keys on one line' => "/**\n * @return array{a: int, b: int, c: int, d: int}\n */",
    'a list shape of four' => "/**\n * @return list{int, int, int, string}\n */",
]);

test('up to three keys on one line are fine', function (string $docblock): void {
    expect(shapeViolations($docblock))->toBe([]);
})->with([
    'one key' => "/**\n * @return array{a: int}\n */",
    'two keys' => "/**\n * @return array{a: int, b: string}\n */",
    'three keys' => "/**\n * @return array{a: int, b: int, c: int}\n */",
    'a tuple' => "/**\n * @return array{int, int}\n */",
    'a list shape' => "/**\n * @return list{int, string}\n */",
]);

test('the line of an inline shape is at most 80 characters, indentation included', function (): void {
    $code = static fn (int $length): string => "<?php\n    /** @return array{a: int, b: ".str_repeat('x', $length - 37)."} */\n";

    expect(scan(new DocblockShapeCheck, 'x.php', $code(80)))->toBe([])
        ->and(scan(new DocblockShapeCheck, 'x.php', $code(81)))->toHaveCount(1)
        ->and(scan(new DocblockShapeCheck(100), 'x.php', $code(81)))->toBe([]);
});

test('param, var, phpstan-type and import tags are covered', function (): void {
    $keys = 'a: int, b: int, c: int, d: int';
    $docblock = "/**\n * @param array{{$keys}} \$x\n * @var array{{$keys}}\n"
        ." * @phpstan-type Row array{{$keys}}\n */";

    expect(shapeViolations($docblock))->toHaveCount(3);
});

test('empty and open shapes are not covered', function (): void {
    expect(shapeViolations("/**\n * @return array{}\n */"))->toBe([])
        ->and(shapeViolations("/**\n * @return array{a: int, ...}\n */"))->toBe([]);
});

test('an outer shape reported hides the shapes inside it', function (): void {
    $violations = shapeViolations("/**\n * @return array{a: array{x: int, y: int}, b: int, c: int, d: int}\n */");

    expect($violations)->toHaveCount(1);
});

test('an inner shape of a correct outer shape is checked on its own', function (): void {
    $docblock = "/**\n * @return array{\n *     a: array{x: int, y: int, z: int, w: int},\n *     b: int,\n * }\n */";

    $violations = shapeViolations($docblock);

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->line)->toBe(4);
});

test('a nested shape written one key per line is fine', function (): void {
    $docblock = "/**\n * @return array{\n *     a: array{\n *         x: int,\n *         y: int,\n *     },\n *     b: int,\n * }\n */";

    expect(shapeViolations($docblock))->toBe([]);
});

test('types without a shape and plain comments are not covered', function (): void {
    expect(shapeViolations("/**\n * @return list<array<string, int>>\n */"))->toBe([])
        ->and(scan(new DocblockShapeCheck, 'x.php', "<?php\n/* array{a: int, b: int} */\n// array{a: int, b: int}\n"))->toBe([]);
});
