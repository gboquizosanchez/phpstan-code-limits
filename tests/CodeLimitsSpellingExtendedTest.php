<?php

declare(strict_types=1);

namespace Tests;

use Boquizo\PHPStanCodeLimits\CodeLimitsRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<CodeLimitsRule>
 */
final class CodeLimitsSpellingExtendedTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(CodeLimitsRule::class);
    }

    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__.'/../extension.neon',
            __DIR__.'/Fixtures/spelling.neon',
        ];
    }

    public function test_the_list_is_extended_from_the_configuration(): void
    {
        $this->analyse([__DIR__.'/Fixtures/SpellingOptional.php'], [
            ['use the American spelling "canceled" instead of "cancelled".', 6],
            ['use the American spelling "color" instead of "colour".', 7],
            ['use the American spelling "behavior" instead of "behaviour".', 7],
        ]);
    }
}
