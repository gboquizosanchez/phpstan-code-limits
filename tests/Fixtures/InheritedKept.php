<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Override;

final class InheritedKept extends InheritedBase
{
    /**
     * @param  list<positive-int>  $ids
     * @return array<string, int>
     */
    #[Override]
    protected function casts(array $ids): array
    {
        return [];
    }
}
