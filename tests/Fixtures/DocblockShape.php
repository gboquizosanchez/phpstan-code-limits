<?php

declare(strict_types=1);

namespace Tests\Fixtures;

final class DocblockShape
{
    /**
     * @return array{a: int, b: string, c: int, d: int}
     */
    public function inline(): array
    {
        return [
            'a' => 1,
            'b' => 'x',
        ];
    }

    /**
     * @param  array{id: int, name: string}  $row
     */
    public function param(array $row): void {}

    /**
     * @return array{
     *     a: int,
     *     b: string,
     * }
     */
    public function multiline(): array
    {
        return [
            'a' => 1,
            'b' => 'x',
        ];
    }
}
