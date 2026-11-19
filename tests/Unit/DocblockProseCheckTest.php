<?php

declare(strict_types=1);

use Boquizo\PHPStanCodeLimits\Checks\DocblockProseCheck;
use Boquizo\PHPStanCodeLimits\Checks\Violation;

const PROSE_ONLY = 'the docblock is only prose; remove it unless it explains a non-obvious why, a known limit or a safety reason.';
const PROSE_MIXED = 'the text before the tags narrates the code; keep the tags and remove it unless it explains a non-obvious why, a known limit or a safety reason.';

/**
 * @return list<Violation>
 */
function proseViolations(string $docblock, string $declaration = 'public function run(): void {}'): array
{
    $code = "<?php\nfinal class A\n{\n{$docblock}\n    {$declaration}\n}\n";

    return scan(new DocblockProseCheck, 'x.php', $code);
}

test('the rule id is docblockProse', function (): void {
    expect(new DocblockProseCheck()->id())->toBe('docblockProse');
});

test('a docblock that is only prose is reported at the line of the declaration', function (): void {
    $violations = proseViolations("    /**\n     * Runs the thing.\n     */");

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->rule)->toBe('docblockProse')
        ->and($violations[0]->line)->toBe(7)
        ->and($violations[0]->message)->toBe(PROSE_ONLY);
});

test('a one line prose docblock is reported on every kind of declaration', function (string $declaration): void {
    expect(proseViolations('    /** The thing. */', $declaration))->toHaveCount(1);
})->with([
    'method' => 'public function run(): void {}',
    'property' => 'private int $count = 0;',
    'constant' => 'public const int LIMIT = 1;',
    'abstract method' => 'abstract public function run(): void;',
]);

test('prose on a class, an enum case, a trait and a function is reported', function (): void {
    $code = "<?php\n/** A class. */\nfinal class A {}\n/** A trait. */\ntrait T {}\n"
        ."enum E\n{\n    /** A case. */\n    case One;\n}\n/** A function. */\nfunction f() {}\n";

    expect(scan(new DocblockProseCheck, 'x.php', $code))->toHaveCount(4);
});

test('a mixed docblock with several lines of text is reported', function (): void {
    $violations = proseViolations("    /**\n     * Does the thing\n     * in two lines.\n     *\n     * @return list<string>\n     */", 'public function run(): array {}');

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->message)->toBe(PROSE_MIXED);
});

test('a mixed docblock with a shape is reported for its text, never for the shape', function (): void {
    $docblock = "    /**\n     * First line.\n     * Second line.\n     *\n     * @return array{\n     *     a: int,\n     * }\n     */";

    expect(proseViolations($docblock, 'public function run(): array {}'))->toHaveCount(1);
});

test('one line of text before a tag is kept', function (): void {
    expect(proseViolations("    /**\n     * Why: the queue has no limit.\n     *\n     * @throws RuntimeException\n     */"))->toBe([]);
});

test('docblocks with only tags are never reported', function (string $docblock): void {
    expect(proseViolations($docblock))->toBe([]);
})->with([
    'one line shape' => '    /** @return array{a: int} */',
    'multiline shape' => "    /**\n     * @return array{\n     *     a: int,\n     * }\n     */",
    'generic' => '    /** @return list<string> */',
    'phpstan-type' => '    /** @phpstan-type Row array{a: int} */',
    'inheritdoc tag' => '    /** @inheritDoc */',
    'inheritdoc inline' => '    /** {@inheritDoc} */',
    'empty' => '    /** */',
]);

test('text after the first tag does not count', function (): void {
    $docblock = "    /**\n     * @param int \$a\n     *   The first one\n     *   and its meaning.\n     */";

    expect(proseViolations($docblock, 'public function run(int $a): void {}'))->toBe([]);
});

test('comments that are not docblocks and docblocks on statements are not covered', function (): void {
    $code = "<?php\n// A comment.\n/* Another. */\n\$a = 1;\n/** A note. */\n\$b = 2;\n";

    expect(scan(new DocblockProseCheck, 'x.php', $code))->toBe([]);
});

test('a declaration without a docblock is fine', function (): void {
    expect(scan(new DocblockProseCheck, 'x.php', "<?php\nfinal class A { public function run(): void {} }\n"))->toBe([]);
});
