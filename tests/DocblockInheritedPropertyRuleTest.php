<?php

declare(strict_types=1);

namespace Tests;

use Boquizo\PHPStanCodeLimits\DocblockInheritedPropertyRule;
use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<DocblockInheritedPropertyRule>
 */
final class DocblockInheritedPropertyRuleTest extends RuleTestCase
{
    #[Override]
    protected function getRule(): Rule
    {
        return new DocblockInheritedPropertyRule;
    }

    public function test_it_reports_a_var_the_parent_already_declares(): void
    {
        $this->analyse([__DIR__.'/Fixtures/InheritedChild.php'], [
            ['@var repeats the type the parent already declares; remove it.', 12],
        ]);
    }
}
