<?php

declare(strict_types=1);

use Boquizo\PHPStanCodeLimits\Checks\SpellingCheck;
use Boquizo\PHPStanCodeLimits\Checks\Violation;

const SPELLING_WORDS = [
    'anonymise' => 'anonymize',
    'behaviour' => 'behavior',
    'colour' => 'color',
    'centre' => 'center',
    'licence' => 'license',
];

/**
 * @param  array<string, string>  $words
 * @return list<Violation>
 */
function spellingViolations(string $code, array $words = SPELLING_WORDS): array
{
    return scan(new SpellingCheck($words), 'x.php', $code);
}

test('the rule id is spelling', function (): void {
    expect(new SpellingCheck([])->id())->toBe('spelling');
});

test('a British word in a comment, a docblock and a string is reported', function (): void {
    $code = <<<'PHP'
        <?php
        // The colour of it.
        /**
         * Keeps the behaviour.
         */
        $a = 'Use the centre.';
        $b = "A licence here";
        PHP;

    $violations = spellingViolations($code);

    expect($violations)->toHaveCount(4)
        ->and($violations[0]->rule)->toBe('spelling')
        ->and($violations[0]->line)->toBe(2)
        ->and($violations[0]->message)->toBe('use the American spelling "color" instead of "colour".')
        ->and($violations[1]->line)->toBe(4)
        ->and($violations[1]->message)->toBe('use the American spelling "behavior" instead of "behaviour".')
        ->and($violations[2]->line)->toBe(6)
        ->and($violations[3]->line)->toBe(7);
});

test('the suggestion keeps the case of the word found', function (): void {
    $violations = spellingViolations("<?php\n\$a = 'Colour COLOUR colour';");

    expect($violations)->toHaveCount(3)
        ->and($violations[0]->message)->toBe('use the American spelling "Color" instead of "Colour".')
        ->and($violations[1]->message)->toBe('use the American spelling "COLOR" instead of "COLOUR".')
        ->and($violations[2]->message)->toBe('use the American spelling "color" instead of "colour".');
});

test('every occurrence is reported with its own line', function (): void {
    $violations = spellingViolations("<?php\n/*\n colour\n colour */\n\$a = 'colour colour';");

    expect($violations)->toHaveCount(4)
        ->and(array_map(static fn (Violation $v): int => $v->line, $violations))->toBe([3, 4, 5, 5]);
});

test('names, variables and namespaces are checked word by word', function (): void {
    $code = <<<'PHP'
        <?php
        namespace App\Colour;
        final class Report
        {
            public const COLOUR_CODE = 1;
            public function getColourName(string $colour, int $licenceId): int
            {
                return $this->behaviourFlag + self::COLOUR_CODE;
            }
        }
        PHP;

    $violations = spellingViolations($code);
    $messages = array_map(static fn (Violation $v): string => $v->message, $violations);

    expect($messages)->toBe([
        'use the American spelling "Color" instead of "Colour".',
        'use the American spelling "COLOR" instead of "COLOUR".',
        'use the American spelling "Color" instead of "Colour".',
        'use the American spelling "color" instead of "colour".',
        'use the American spelling "license" instead of "licence".',
        'use the American spelling "behavior" instead of "behaviour".',
        'use the American spelling "COLOR" instead of "COLOUR".',
    ])
        ->and($violations[0]->line)->toBe(2)
        ->and($violations[1]->line)->toBe(5);
});

test('names in imports are skipped but the declarations are not', function (): void {
    $code = <<<'PHP'
        <?php
        namespace App;
        use Vendor\Colour\Centre;
        use Vendor\{Behaviour, Licence as Other};
        final class Report
        {
            use Colour;
            public function run(): void
            {
                $x = static function () use ($colour): void {};
            }
        }
        PHP;

    $violations = spellingViolations($code);

    expect($violations)->toHaveCount(1)
        ->and($violations[0]->line)->toBe(10);
});

test('a name that only contains a British word is not reported', function (): void {
    $code = "<?php\n\$discolour = colourlessName(\$colours, \$behaviours);";

    expect(spellingViolations($code))->toBe([]);
});

test('acronyms and digits split like words', function (): void {
    $violations = spellingViolations("<?php\n\$HTTPColour2 = \$colour2Name + \$XMLCentre;");

    expect($violations)->toHaveCount(3);
});

test('a British word inside a longer word is not reported', function (): void {
    $code = "<?php\n\$a = 'colourful discolour colours behaviours licenced concentre anonymised';";

    expect(spellingViolations($code))->toBe([]);
});

test('words that merely look British are never matched', function (): void {
    $code = "<?php\n// otherwise, exercise and promise; catalogue is fine too.";

    expect(spellingViolations($code, ['catalogue' => 'catalog']))->toHaveCount(1)
        ->and(spellingViolations($code, SPELLING_WORDS))->toBe([]);
});

test('an interpolated string and a heredoc are checked, text and variables', function (): void {
    $code = <<<'PHP'
        <?php
        $colour = 1;
        $a = "The colour is {$colour} and $colour";
        $b = <<<TEXT
        Line one
        The behaviour $colour
        TEXT;
        PHP;

    $violations = spellingViolations($code);

    expect(array_map(static fn (Violation $v): int => $v->line, $violations))->toBe([2, 3, 3, 3, 6, 6]);
});

test('a word followed by punctuation or inside a hyphenated word is reported', function (): void {
    $violations = spellingViolations("<?php\n// colour, (centre) and colour-blind.");

    expect($violations)->toHaveCount(3);
});

test('the optional word is only reported when it is in the list', function (): void {
    $code = "<?php\n\$a = 'The job was cancelled.';";

    expect(spellingViolations($code))->toBe([])
        ->and(spellingViolations($code, ['cancelled' => 'canceled']))->toHaveCount(1);
});

test('an empty list reports nothing', function (): void {
    expect(spellingViolations("<?php\n// colour", []))->toBe([]);
});

test('word keys written in any case match', function (): void {
    expect(spellingViolations("<?php\n// colour", ['Colour' => 'color']))->toHaveCount(1);
});

test('regex characters in a word are taken literally', function (): void {
    expect(spellingViolations("<?php\n// a.b axb", ['a.b' => 'ab']))->toHaveCount(1);
});

test('a text with a letter with a diacritic is not English and is skipped', function (): void {
    expect(spellingViolations("<?php\n\$a = 'Le colour de fidélité';"))->toBe([])
        ->and(spellingViolations("<?php\n// la couleur, ñ, colour"))->toBe([])
        ->and(spellingViolations("<?php\n\$a = 'Kiosk status colour';"))->toHaveCount(1);
});

test('a text with a foreign word is skipped, and any other text is checked', function (): void {
    $words = ['colour' => 'color'];
    $foreign = ['un', 'pour'];

    $french = scan(new SpellingCheck($words, $foreign), 'x.php', "<?php\n\$a = 'Un colour pour vous';");
    $english = scan(new SpellingCheck($words, $foreign), 'x.php', "<?php\n\$a = 'A unique colour for you';");
    $comment = scan(new SpellingCheck($words, $foreign), 'x.php', "<?php\n// Pour the colour");

    expect($french)->toBe([])
        ->and($english)->toHaveCount(1)
        ->and($comment)->toBe([]);
});

test('without foreign words only the diacritics skip a text', function (): void {
    expect(spellingViolations("<?php\n\$a = 'Un colour pour vous';"))->toHaveCount(1);
});

test('names are checked whatever the language of the texts', function (): void {
    $check = new SpellingCheck(['colour' => 'color'], ['un']);

    expect(scan($check, 'x.php', "<?php\n\$colour = 'un café';"))->toHaveCount(1);
});

test('a file whose path matches a skip pattern is not checked', function (): void {
    $pattern = '~(^|/)lang/(?!en($|[/_-]))[a-z]{2,3}([_-][A-Za-z]+)?/~';
    $check = new SpellingCheck(['centre' => 'center'], [], [$pattern]);
    $code = "<?php\nreturn ['k' => 'Centre'];";

    expect(scan($check, 'lang/fr/shop.php', $code))->toBe([])
        ->and(scan($check, '/app/resources/lang/pt_BR/shop.php', $code))->toBe([])
        ->and(scan($check, 'lang/en/shop.php', $code))->toHaveCount(1)
        ->and(scan($check, 'lang/en_GB/shop.php', $code))->toHaveCount(1)
        ->and(scan($check, 'app/Language/shop.php', $code))->toHaveCount(1);
});
