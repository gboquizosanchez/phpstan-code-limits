<?php

declare(strict_types=1);

namespace Tests\Fixtures;

final class DocblockRedundant
{
    /**
     * @throws \Throwable
     * @throws \RuntimeException
     * @throws \RuntimeException
     */
    public function rename(string $name): string
    {
        return $name;
    }

    /**
     * Get the name.
     *
     * @return list<string>
     */
    public function getName(): array
    {
        return [];
    }
}
