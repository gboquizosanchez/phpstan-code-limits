<?php

declare(strict_types=1);

namespace Boquizo\PHPStanCodeLimits\Checks;

/**
 * @phpstan-type Group array{
 *     suffixes: list<string>,
 *     stems: array<string, string>,
 * }
 * @phpstan-type Data array{
 *     groups: list<Group>,
 *     singles: array<string, string>,
 * }
 */
final class BritishSpellings
{
    private const string FILE = '%s/../../resources/british-spellings.json';

    /**
     * @param  array<string, string>  $add  British => American
     * @param  list<string>  $skip  British words to turn off
     * @return array<string, string>
     */
    public static function words(array $add, array $skip): array
    {
        $skipped = array_flip(array_map(mb_strtolower(...), $skip));
        $kept = array_diff_key(self::defaults(), $skipped);

        return [
            ...$kept,
            ...array_change_key_case($add),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function defaults(): array
    {
        /**
         * @var Data $data
         */
        $data = json_decode(
            (string) file_get_contents(sprintf(self::FILE, __DIR__)),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $words = $data['singles'];
        $groups = $data['groups'];

        foreach ($groups as $group) {
            $words = [
                ...$words,
                ...self::expand($group),
            ];
        }

        return $words;
    }

    /**
     * @param  Group  $group
     * @return array<string, string>
     */
    private static function expand(array $group): array
    {
        $stems = $group['stems'];
        $suffixes = $group['suffixes'];
        $words = [];

        foreach ($stems as $british => $american) {
            foreach ($suffixes as $suffix) {
                $words["{$british}{$suffix}"] = "{$american}{$suffix}";
            }
        }

        return $words;
    }
}
