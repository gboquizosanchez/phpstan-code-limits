<?php

declare(strict_types=1);

namespace Tests\Fixtures;

/**
 * Keeps the behaviour of the colour picker.
 */
final class Spelling
{
    public const COLOUR = 'red';

    public function colour(): string
    {
        // Centre the box, otherwise exercise the promise.
        return 'The licence is discoloured and concentrated.';
    }
}
