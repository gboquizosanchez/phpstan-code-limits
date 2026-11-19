<?php

declare(strict_types=1);

namespace Tests\Fixtures;

final class DocblockProse
{
    /** Narrates the code. */
    public function narrated(): void {}

    /** Why: the queue has no limit. */
    // @phpstan-ignore codeLimits.docblockProse (known limit of the queue)
    public function kept(): void {}

    /**
     * First line of text
     * and a second one.
     *
     * @return list<string>
     */
    public function mixed(): array
    {
        return [];
    }

    /** @return list<string> */
    public function tagsOnly(): array
    {
        return [];
    }
}
