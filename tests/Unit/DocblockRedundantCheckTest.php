<?php

declare(strict_types=1);

use Boquizo\PHPStanCodeLimits\Checks\DocblockRedundantCheck;
use Boquizo\PHPStanCodeLimits\Checks\Violation;

/**
 * @return list<Violation>
 */
function redundantViolations(string $member): array
{
    $code = "<?php\nuse Override;\nfinal class A extends B\n{\n{$member}\n}\n";

    return scan(new DocblockRedundantCheck, 'x.php', $code);
}

function redundantMessages(string $member): array
{
    return array_map(static fn (Violation $v): string => $v->message, redundantViolations($member));
}

test('the rule id is docblockRedundant', function (): void {
    expect(new DocblockRedundantCheck()->id())->toBe('docblockRedundant');
});

test('a return type equal to the native one is reported at its line', function (): void {
    $violations = redundantViolations("    /**\n     * @return string\n     */\n    public function run(): string {}");

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->rule)->toBe('docblockRedundant')
        ->and($violations[0]->line)->toBe(6)
        ->and($violations[0]->message)->toBe('@return repeats the native return type; remove it.');
});

test('a type that is the native one written another way is reported', function (string $tag, string $native): void {
    expect(redundantViolations("    /** @return {$tag} */\n    public function run(): {$native} {}"))->toHaveCount(1);
})->with([
    'void' => ['void', 'void'],
    'nullable' => ['string|null', '?string'],
    'union order' => ['null|int|string', 'string|int|null'],
    'fully qualified' => ['\App\Foo', 'Foo'],
    'static' => ['static', 'static'],
]);

test('a return tag that adds something is kept', function (string $member): void {
    expect(redundantViolations($member))->toBe([]);
})->with([
    'a generic' => "    /** @return list<string> */\n    public function run(): array {}",
    'a shape' => "    /**\n     * @return array{\n     *     a: int,\n     * }\n     */\n    public function run(): array {}",
    'an array of' => "    /** @return string[] */\n    public function run(): array {}",
    'a description' => "    /** @return string The name. */\n    public function run(): string {}",
    'a narrower type' => "    /** @return non-empty-string */\n    public function run(): string {}",
    'no native type' => "    /** @return string */\n    public function run() {}",
]);

test('a plain return on an override is reported, a generic one is not', function (): void {
    expect(redundantViolations("    /** @return string */\n    #[Override]\n    public function run(): string {}"))->toHaveCount(1)
        ->and(redundantViolations("    /** @return array<string, string> */\n    #[Override]\n    public function run(): array {}"))->toBe([]);
});

test('a param equal to the native one is reported, one that adds something is kept', function (): void {
    $member = "    /**\n     * @param string \$a\n     * @param list<int> \$b\n     * @param int \$c The count.\n     */\n    public function run(string \$a, array \$b, int \$c): void {}";

    $violations = redundantViolations($member);

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->message)->toBe('@param $a repeats the native type; remove it.')
        ->and($violations[0]->line)->toBe(6);
});

test('a var equal to the native property or constant type is reported', function (): void {
    expect(redundantViolations("    /** @var string */\n    private string \$a;"))->toHaveCount(1)
        ->and(redundantViolations("    /** @var int */\n    public const int A = 1;"))->toHaveCount(1)
        ->and(redundantViolations("    /** @var string */\n    private \$a;"))->toBe([])
        ->and(redundantViolations("    /** @var list<string> */\n    private array \$a;"))->toBe([]);
});

test('throws Throwable and a repeated throws are reported', function (): void {
    $member = "    /**\n     * @throws Throwable\n     * @throws RuntimeException\n     * @throws RuntimeException\n     */\n    public function run(): void {}";

    expect(redundantMessages($member))->toBe([
        '@throws Throwable says nothing, any code can throw it; remove it.',
        '@throws RuntimeException is written twice; remove one.',
    ]);
});

test('a throws of another exception is kept', function (): void {
    expect(redundantViolations("    /** @throws RuntimeException */\n    public function run(): void {}"))->toBe([])
        ->and(redundantViolations("    /** @throws Throwable When the queue is down. */\n    public function run(): void {}"))->toBe([]);
});

test('a description made of the words of the name is reported', function (string $name, string $text): void {
    $violations = redundantViolations("    /**\n     * {$text}\n     *\n     * @return list<string>\n     */\n    public function {$name}(): array {}");

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->message)->toBe('the description only repeats the name; remove it.')
        ->and($violations[0]->line)->toBe(6);
})->with([
    'get' => ['getName', 'Get the name.'],
    'returns' => ['getName', 'Returns the name.'],
    'plural' => ['items', 'The items.'],
    'snake' => ['get_name', 'Get name'],
]);

test('a description with more than the name is kept', function (): void {
    expect(redundantViolations("    /**\n     * Get the name, trimmed.\n     */\n    public function getName(): string {}"))->toBe([])
        ->and(redundantViolations("    /**\n     * Get the name.\n     *\n     * It is cached.\n     */\n    public function getName(): string {}"))->toBe([]);
});

test('functions are covered and a docblock without tags or text is not', function (): void {
    $code = "<?php\n/** @return int */\nfunction f(): int {}\n/** */\nfunction g(): int {}\nfunction h(): int {}\n";

    expect(scan(new DocblockRedundantCheck, 'x.php', $code))->toHaveCount(1);
});
