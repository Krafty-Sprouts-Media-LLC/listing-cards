<?php

/**
 * Tests for the plugin's manifest and the cards its class answers.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

use KraftySprouts\ListingCards\ListingCards;
use KraftySprouts\ListingCards\Tests\Support\FakeBodies;
use KraftySprouts\ListingCards\Tests\Support\FakeHttp;
use KraftySprouts\ListingCards\Tests\Support\FakeJobs;
use KraftySprouts\ListingCards\Tests\Support\FakeSettings;
use KraftySprouts\ListingCards\Tests\Support\SpyCardsChanged;

it('declares one article card named listing', function (): void {
    $manifest = manifest();
    $card = $manifest['contributes']['cards'][0];
    $fields = collectFields($card['fields']);

    expect($manifest['name'])->toBe('krafty-sprouts/listing-cards')
        ->and($manifest['code'])->toBe('listing-cards')
        ->and($manifest['requires']['teme'])->toBe('^1.29 || ^2.0')
        ->and($manifest['contributes']['cards'])->toHaveCount(1)
        ->and($card['id'])->toBe('listing')
        ->and($card['places'])->toBe(['articles'])
        ->and($card['edit'])->toBe('inline')
        ->and(array_keys($fields))->toBe(['link', 'style', 'button'])
        ->and($fields['link'])->toMatchArray(['type' => 'text', 'required' => true, 'maxLength' => 500])
        ->and($fields['style']['type'])->toBe('select')
        ->and($fields['style']['default'])->toBe('compact')
        ->and(array_keys($fields['style']['options']))->toBe(['compact', 'full'])
        ->and($fields['button'])->toMatchArray(['type' => 'text', 'maxLength' => 30]);
});

it('styles the card with its own sheet and lets it load store images', function (): void {
    $contributes = manifest()['contributes'];

    expect($contributes['styles'])->toBe([['output' => 'card:listing', 'file' => 'dist/listing.css']])
        ->and(is_file(__DIR__.'/../../dist/listing.css'))->toBeTrue()
        ->and($contributes['csp'])->toBe(['img' => ['ps.w.org', 's.w.org', 'ts.w.org', '*.mzstatic.com']]);
});

it('reads the theme’s own design tokens', function (): void {
    $css = (string) file_get_contents(__DIR__.'/../../dist/listing.css');

    expect($css)->toContain('var(--teme-accent')
        ->and($css)->toContain('var(--teme-on-accent')
        ->and($css)->toContain('var(--teme-rule')
        ->and($css)->toContain('var(--teme-muted')
        ->and($css)->not->toContain('--color-')
        // Narrow columns, not only narrow screens, stack the card.
        ->and($css)->toContain('.card-plugin-listing-cards-listing { container: lc-card / inline-size; }')
        ->and($css)->toContain('@container lc-card (max-width: 30rem)');
});

it('keeps its button readable and its name in place whatever the theme says of links and headings', function (): void {
    // A theme's layer beats a plugin's: "a { color: inherit }" drew the label in the button's own colour.
    $css = (string) file_get_contents(__DIR__.'/../../dist/listing.css');

    expect($css)->toMatch('/\.lc-button \{[^}]*\bcolor: var\(--lc-on-accent\) !important;/')
        ->and($css)->toMatch('/\.lc-name \{ margin: 0 !important;/');
});

it('declares only the settings it uses', function (): void {
    $settings = collectFields(manifest()['contributes']['settings']);

    expect(array_keys($settings))->toBe(['country', 'new_tab'])
        ->and($settings['country']['type'])->toBe('select')
        ->and($settings['country']['default'])->toBe('us')
        ->and(array_keys($settings['country']['options']))->toBe(['us', 'gb', 'ca', 'au', 'ng', 'in', 'de', 'fr', 'es', 'it', 'nl', 'br', 'mx', 'jp'])
        ->and($settings['new_tab'])->toMatchArray(['type' => 'boolean', 'default' => true]);
});

it('answers a handler for each declared job and lists its hooks', function (): void {
    $manifest = manifest();
    $plugin = new ListingCards(new FakeSettings(), new FakeHttp(), new FakeJobs(), new FakeBodies(), new SpyCardsChanged());

    expect(array_keys($plugin->jobs()))->toBe(array_column($manifest['jobs'], 'key'))
        ->and($manifest['hooks'])->toBe(['ContentPublished', 'ContentRestored', 'ContentUnpublished', 'ContentTrashed', 'ContentDeleted'])
        ->and(array_column($manifest['jobs'], 'tries', 'key'))->toBe(['sync-item' => 3, 'fetch-listing' => 3, 'refresh-listings' => 1])
        ->and($manifest['schedules'])->toBe([['job' => 'refresh-listings', 'every' => 'day']]);
});

it('reaches wordpress.org and the App Store, and reads both', function (): void {
    $plugin = new ListingCards(new FakeSettings(), new FakeHttp(), new FakeJobs(), new FakeBodies(), new SpyCardsChanged());

    expect(manifest()['hosts'])->toBe(['api.wordpress.org', 'itunes.apple.com'])
        ->and(array_map(fn ($source) => $source->key(), $plugin->sources()->all()))->toBe(['wordpress-plugin', 'wordpress-theme', 'app-store'])
        ->and(manifest()['version'])->toBe('0.2.2');
});

it('answers a card for each declared id', function (): void {
    $declared = array_column(manifest()['contributes']['cards'], 'id');

    expect(array_keys(new ListingCards(new FakeSettings(), new FakeHttp(), new FakeJobs(), new FakeBodies(), new SpyCardsChanged())->cards()))->toBe($declared);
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

it('has what the directory shows: an icon, pictures, a licence and links', function (): void {
    $root = __DIR__.'/../..';
    $manifest = manifest();
    $composer = json_decode((string) file_get_contents($root.'/composer.json'), true, 512, JSON_THROW_ON_ERROR);

    expect(is_file($root.'/LICENSE'))->toBeTrue()
        ->and(is_file($root.'/'.$manifest['icon']))->toBeTrue()
        ->and($manifest['screenshots'])->not->toBe([])
        ->and($composer['require']['teme/contracts'])->toBe($manifest['requires']['teme'])
        ->and(array_keys($composer['support']))->toBe(['issues', 'docs', 'security'])
        ->and($composer['description'])->not->toContain('Google Play');

    foreach ($manifest['screenshots'] as $picture) {
        expect(is_file($root.'/'.$picture['path']))->toBeTrue();
    }
});
