<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Override;

final class InheritedChild extends InheritedBase
{
    /** @var list<string> */
    protected array $fillable = ['a'];

    /** @var non-empty-list<string> */
    protected array $hidden = ['b'];

    /**
     * @param  list<int>  $ids
     * @return array<string, string>
     */
    #[Override]
    protected function casts(array $ids): array
    {
        return [];
    }
}
