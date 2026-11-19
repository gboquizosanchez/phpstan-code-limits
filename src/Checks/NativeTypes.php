<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

final class NativeTypes
{
    public static function same(string $docblock, string $native): bool
    {
        return $native !== ''
            && self::normalize($docblock) === self::normalize($native);
    }

    public static function normalize(string $type): string
    {
        $type = preg_replace('/[\s()]+/', '', $type) ?? $type;

        if (str_starts_with($type, '?')) {
            $type = sprintf('%s|null', mb_substr($type, 1));
        }

        $names = array_map(self::shortName(...), explode('|', $type));

        sort($names);

        return implode('|', $names);
    }

    private static function shortName(string $name): string
    {
        $path = str_replace('\\', '/', $name);

        return mb_strtolower(basename($path));
    }
}
