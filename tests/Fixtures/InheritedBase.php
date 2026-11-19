<?php

declare(strict_types=1);

namespace Tests\Fixtures;

abstract class InheritedBase
{
    /** @var list<string> */
    protected array $fillable = [];

    /** @var list<string> */
    protected array $hidden = [];

    /**
     * @param  list<int>  $ids
     * @return array<string, string>
     */
    abstract protected function casts(array $ids): array;
}
