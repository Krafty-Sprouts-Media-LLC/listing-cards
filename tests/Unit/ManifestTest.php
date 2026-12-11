<?php

/**
 * Tests for the plugin's manifest and the cards its class answers.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

use KraftySprouts\ListingCards\ListingCards;

it('declares one article card named listing', function (): void {
    $manifest = manifest();
    $card = $manifest['contributes']['cards'][0];
    $fields = collectFields($card['fields']);

    expect($manifest['name'])->toBe('krafty-sprouts/listing-cards')
        ->and($manifest['code'])->toBe('listing-cards')
        ->and($manifest['requires']['teme'])->toBe('^1.21')
        ->and($manifest['contributes']['cards'])->toHaveCount(1)
        ->and($card['id'])->toBe('listing')
        ->and($card['places'])->toBe(['articles'])
        ->and(array_keys($fields))->toBe(['link', 'style', 'button'])
        ->and($fields['link'])->toMatchArray(['type' => 'text', 'required' => true, 'maxLength' => 500])
        ->and($fields['style']['type'])->toBe('select')
        ->and($fields['style']['default'])->toBe('compact')
        ->and(array_column($fields['style']['options'], 'value'))->toBe(['compact', 'full'])
        ->and($fields['button'])->toMatchArray(['type' => 'text', 'maxLength' => 30]);
});

it('answers a card for each declared id', function (): void {
    $declared = array_column(manifest()['contributes']['cards'], 'id');

    expect(array_keys(new ListingCards()->cards()))->toBe($declared);
});

/**
 * A card's fields by key.
 *
 * @param  list<array<string, mixed>>  $fields
 * @return array<string, array<string, mixed>>
 */
function collectFields(array $fields): array
{
    return array_column($fields, null, 'key');
}
