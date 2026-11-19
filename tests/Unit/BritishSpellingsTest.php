<?php

declare(strict_types=1);

use Boquizo\PHPStanCodeLimits\Checks\BritishSpellings;

test('the defaults cover the stems with their suffixes', function (string $british, string $american): void {
    expect(BritishSpellings::words([], []))->toHaveKey($british, $american);
})->with([
    ['colour', 'color'],
    ['colourful', 'colorful'],
    ['behavioural', 'behavioral'],
    ['neighbourhood', 'neighborhood'],
    ['favourite', 'favorite'],
    ['organisation', 'organization'],
    ['initialised', 'initialized'],
    ['recognising', 'recognizing'],
    ['anonymisation', 'anonymization'],
    ['analyse', 'analyze'],
    ['analysed', 'analyzed'],
    ['centre', 'center'],
    ['centred', 'centered'],
    ['licence', 'license'],
    ['licences', 'licenses'],
    ['travelling', 'traveling'],
    ['modelled', 'modeled'],
    ['practising', 'practicing'],
    ['scepticism', 'skepticism'],
    ['fulfilment', 'fulfillment'],
]);

test('words that merely look British are never produced', function (string $word): void {
    expect(BritishSpellings::words([], []))->not->toHaveKey($word);
})->with([
    'otherwise', 'exercise', 'promise', 'advertise', 'surprise', 'revise',
    'comprise', 'supervise', 'analyses', 'analysis', 'emphasis', 'paralysis',
    'catalogue', 'dialogue', 'cancelled', 'cancelling', 'grey', 'judgement',
    'glamour', 'color', 'organize', 'center', 'license',
]);

test('no American form is also listed as British', function (): void {
    $words = BritishSpellings::words([], []);

    expect(array_intersect(array_keys($words), $words))->toBe([]);
});

test('every key is lower case and differs from its American form', function (): void {
    foreach (BritishSpellings::words([], []) as $british => $american) {
        expect($british)->toBe(mb_strtolower($british))
            ->and($american)->not->toBe($british);
    }
});

test('added pairs go on top of the defaults and can replace one', function (): void {
    $words = BritishSpellings::words(['Cancelled' => 'canceled', 'colour' => 'colr'], []);

    expect($words)->toHaveKey('cancelled', 'canceled')
        ->and($words)->toHaveKey('colour', 'colr')
        ->and($words)->toHaveKey('behaviour', 'behavior');
});

test('skipped words are removed in any case and unknown ones are ignored', function (): void {
    $words = BritishSpellings::words([], ['Colour', 'nonsense']);

    expect($words)->not->toHaveKey('colour')
        ->and($words)->toHaveKey('colourful', 'colorful');
});
