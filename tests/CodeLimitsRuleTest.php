<?php

declare(strict_types=1);

namespace Tests;

use Boquizo\PHPStanCodeLimits\CodeLimitsRule;
use Override;
use PHPStan\Analyser\Error;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<CodeLimitsRule>
 */
final class CodeLimitsRuleTest extends RuleTestCase
{
    private const string FIXTURE = __DIR__.'/Fixtures/Violations.php';

    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(CodeLimitsRule::class);
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__.'/../extension.neon'];
    }

    public function test_it_reports_every_check(): void
    {
        $this->analyse([self::FIXTURE], [
            ['constructor with promoted properties must have one parameter per line with a trailing comma.', 9],
            ['params() has 4 parameters, the limit is 3.', 11],
            ['returns() has 4 return statements, the limit is 3.', 13],
            ['signature(): signature is 96 characters on one line, write one parameter per line with a trailing comma.', 30],
            ['make it static unless it uses $this.', 34],
            ['iterate over a variable, a property or a single call without calls in its arguments; assign anything else to a named variable first.', 38],
            ['use string interpolation or sprintf() instead of concatenation.', 39],
            ['throw_if(): the statement is 85 characters on one line, write one argument per line with a trailing comma.', 42],
            ['write each condition of the arm on its own line.', 45],
            ['pair() returns a tuple; return a small readonly value object instead.', 49],
            ['list the use() variables in the order of their first usage: $c, $d.', 52],
            ['two or more nested calls in the arguments, assign the inner call to a named variable first.', 55],
            ['use string interpolation or sprintf() instead of concatenation.', 57],
            ['use three ASCII dots "..." instead of the ellipsis character.', 57],
        ]);
    }

    public function test_it_reports_trans_choice_calls_without_one_argument_per_line(): void
    {
        $message = 'trans_choice(): write one argument per line with a trailing comma when passing a replacement array.';

        $this->analyse([__DIR__.'/Fixtures/TransChoice.php'], [
            [$message, 5],
            [$message, 7],
            [$message, 15],
        ]);
    }

    public function test_it_reports_british_spelling_in_comments_and_strings(): void
    {
        $this->analyse([__DIR__.'/Fixtures/Spelling.php'], [
            ['use the American spelling "behavior" instead of "behaviour".', 8],
            ['use the American spelling "color" instead of "colour".', 8],
            ['the docblock is only prose; remove it unless it explains a non-obvious why, a known limit or a safety reason.', 10],
            ['use the American spelling "COLOR" instead of "COLOUR".', 12],
            ['use the American spelling "color" instead of "colour".', 14],
            ['use the American spelling "Center" instead of "Centre".', 16],
            ['use the American spelling "license" instead of "licence".', 17],
        ]);
    }

    public function test_it_reports_array_shapes_not_written_one_key_per_line(): void
    {
        $message = 'write the array shape one key per line with a trailing comma.';

        $this->analyse([__DIR__.'/Fixtures/DocblockShape.php'], [
            [$message, 10],
        ]);
    }

    public function test_it_reports_docblocks_that_repeat_the_code(): void
    {
        $this->analyse([__DIR__.'/Fixtures/DocblockRedundant.php'], [
            ['@throws Throwable says nothing, any code can throw it; remove it.', 10],
            ['@throws \\RuntimeException is written twice; remove one.', 12],
            ['the description only repeats the name; remove it.', 20],
        ]);
    }

    public function test_it_reports_prose_docblocks_and_honors_an_ignore_with_a_reason(): void
    {
        $this->analyse([__DIR__.'/Fixtures/DocblockProse.php'], [
            ['the docblock is only prose; remove it unless it explains a non-obvious why, a known limit or a safety reason.', 10],
            ['the text before the tags narrates the code; keep the tags and remove it unless it explains a non-obvious why, a known limit or a safety reason.', 22],
        ]);
    }

    public function test_it_reports_long_calls_written_on_one_line(): void
    {
        $message = 'sprintf(): the line is longer than 80 characters, write one argument per line with a trailing comma.';

        $this->analyse([__DIR__.'/Fixtures/LongCall.php'], [
            [$message, 7],
            [$message, 18],
        ]);
    }

    public function test_it_skips_comments_and_strings_that_are_not_english(): void
    {
        $this->analyse([__DIR__.'/Fixtures/SpellingFrench.php'], [
            ['use the American spelling "color" instead of "colour".', 7],
        ]);
    }

    public function test_identifiers_are_prefixed_with_code_limits(): void
    {
        $errors = $this->gatherAnalyserErrors([self::FIXTURE]);
        $identifiers = array_map(
            static fn (Error $error): ?string => $error->getIdentifier(),
            $errors,
        );
        sort($identifiers);

        $this->assertSame([
            'codeLimits.closureStatic',
            'codeLimits.closureUseOrder',
            'codeLimits.concat',
            'codeLimits.concat',
            'codeLimits.ellipsis',
            'codeLimits.foreach',
            'codeLimits.matchArm',
            'codeLimits.nestedArgs',
            'codeLimits.params',
            'codeLimits.promotedCtor',
            'codeLimits.returns',
            'codeLimits.signature',
            'codeLimits.throw',
            'codeLimits.tuple',
        ], $identifiers);
    }
}
