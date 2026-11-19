<?php

declare(strict_types=1);

namespace Tests;

use Boquizo\PHPStanCodeLimits\DocblockInheritedRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<DocblockInheritedRule>
 */
final class DocblockInheritedRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new DocblockInheritedRule;
    }

    public function test_it_reports_a_param_and_a_return_the_parent_already_declares(): void
    {
        $this->analyse([__DIR__.'/Fixtures/InheritedChild.php', __DIR__.'/Fixtures/InheritedKept.php'], [
            ['@return repeats the type the parent already declares; remove it.', 21],
            ['@param $ids repeats the type the parent already declares; remove it.', 21],
        ]);
    }
}
