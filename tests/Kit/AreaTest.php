<?php

/**
 * Tests for the Store listings admin area.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use KraftySprouts\ListingCards\Sources\Fetched;
use KraftySprouts\ListingCards\Sources\Parsed;
use KraftySprouts\ListingCards\Store\Listing;
use KraftySprouts\ListingCards\Store\Listings;
use KraftySprouts\ListingCards\Store\Uses;
use PHPUnit\Framework\AssertionFailedError;
use Teme\Testing\TemeTestCase;

uses(TemeTestCase::class);

beforeEach(function (): void {
    // Never balafama's own database: the run must be on the plugin's test database.
    expect(DB::connection()->getDatabaseName())->toMatch('/^listing_cards(_[a-z]+)?_test$/');

    $this->area = $this->plugin(__DIR__.'/../..')->enable(agreeHosts: true)->area();
    // The test queue runs jobs at once, so a save's fetch asks wordpress.org straight away.
    $this->outbound()->answer('api.wordpress.org', 200, (string) file_get_contents(__DIR__.'/../Fixtures/wp-plugin-akismet.json'));
});

it('adds a listing from a store link and fetches it', function (): void {
    $saved = $this->area->save('listings', null, ['link' => 'https://wordpress.org/plugins/akismet/']);

    $listing = new Listings()->byId($saved['id']);

    expect($saved['changed'])->toBeTrue()
        ->and($listing?->externalId)->toBe('akismet')
        ->and($listing?->status)->toBe(Listing::OK)
        ->and($this->outbound()->sent('api.wordpress.org'))->toHaveCount(1)
        ->and(DB::table('listing_cards_listings')->count())->toBe(1);
});

it('adds the same link only once', function (): void {
    $first = $this->area->save('listings', null, ['link' => 'https://wordpress.org/plugins/akismet/']);
    $again = $this->area->save('listings', null, ['link' => 'http://wordpress.org/plugins/akismet/#reviews']);

    expect($again['id'])->toBe($first['id'])
        ->and($again['changed'])->toBeFalse()
        ->and(DB::table('listing_cards_listings')->count())->toBe(1);
});

it('refuses a link no store reads', function (): void {
    expect(fn () => $this->area->save('listings', null, ['link' => 'https://example.com/']))
        ->toThrow(AssertionFailedError::class, 'This isn’t a store link Listing Cards knows. Paste a wordpress.org plugin or theme, or an App Store app, address.');

    expect(DB::table('listing_cards_listings')->count())->toBe(0);
});

it('refuses to change a listing’s link', function (): void {
    $saved = $this->area->save('listings', null, ['link' => 'https://wordpress.org/plugins/akismet/']);

    expect(fn () => $this->area->save('listings', $saved['id'], ['link' => 'https://wordpress.org/plugins/jetpack/']))
        ->toThrow(AssertionFailedError::class, 'Add the new link as its own listing.');
});

it('lists listings with their store link, status and uses', function (): void {
    $listings = new Listings();
    [$akismet] = $listings->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));
    [$astra] = $listings->findOrCreate(new Parsed('wordpress-theme', 'astra', ''));
    $listings->recordFetched($akismet->id, new Fetched('Akismet', rating: 4.7));
    $item = $this->publish('A review');
    new Uses()->replaceFor($item->id, [$akismet->id]);

    $page = $this->area->rows('listings');
    $rows = array_column($page['rows'], null, 'id');

    expect($page['total'])->toBe(2)
        ->and($rows[$akismet->id]['cells']['name']['value'])->toBe('Akismet')
        ->and($rows[$akismet->id]['cells']['source']['value'])->toBe('WordPress.org plugin')
        ->and($rows[$akismet->id]['cells']['rating']['value'])->toBe(4.7)
        ->and($rows[$akismet->id]['cells']['status']['value'])->toBe('OK')
        ->and($rows[$akismet->id]['cells']['used']['value'])->toBe(1)
        ->and($rows[$akismet->id]['unavailable'])->toBe(['delete'])
        ->and($rows[$astra->id]['cells']['name']['value'])->toBe('astra')
        ->and($rows[$astra->id]['cells']['status']['value'])->toBe('Waiting')
        ->and($rows[$astra->id]['cells']['fetched']['value'])->toBe('Never')
        ->and($rows[$astra->id]['unavailable'])->toBe([]);
});

it('shows the last error beside the last fetch', function (): void {
    $listings = new Listings();
    [$akismet] = $listings->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));
    $listings->recordFailed($akismet->id, 'wordpress.org answered 500.');

    $row = $this->area->rows('listings')['rows'][0];

    expect($row['cells']['fetched']['value'])->toBe('Never · wordpress.org answered 500.')
        ->and($row['cells'])->not->toHaveKey('error');
});

it('finds listings by name or id', function (): void {
    $listings = new Listings();
    [$akismet] = $listings->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));
    $listings->findOrCreate(new Parsed('wordpress-theme', 'astra', ''));
    $listings->recordFetched($akismet->id, new Fetched('Spam Shield'));

    expect(array_column($this->area->rows('listings', 'shield')['rows'], 'id'))->toBe([$akismet->id])
        ->and(array_column($this->area->rows('listings', 'astr')['rows'], 'id'))->toHaveCount(1);
});

it('shows a listing’s store link in its form', function (): void {
    [$akismet] = new Listings()->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));

    expect($this->area->values('listings', $akismet->id))->toBe(['link' => 'https://wordpress.org/plugins/akismet/']);
});

it('deletes an unused listing and keeps a used one', function (): void {
    $listings = new Listings();
    [$unused] = $listings->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));
    [$used] = $listings->findOrCreate(new Parsed('wordpress-theme', 'astra', ''));
    $item = $this->publish('A review');
    new Uses()->replaceFor($item->id, [$used->id]);

    $this->area->act('listings', 'delete', [$unused->id]);

    expect($listings->byId($unused->id))->toBeNull()
        ->and($listings->byId($used->id))->not->toBeNull();
});

it('adds an App Store listing in the site’s store country and labels its store', function (): void {
    $this->outbound()->answer('itunes.apple.com', 200, (string) file_get_contents(__DIR__.'/../Fixtures/appstore-facebook.json'));

    $saved = $this->area->save('listings', null, ['link' => 'https://apps.apple.com/us/app/facebook/id284882215']);
    $listing = new Listings()->byId($saved['id']);
    $row = array_column($this->area->rows('listings')['rows'], null, 'id')[$saved['id']];

    expect($listing?->source)->toBe('app-store')
        ->and($listing?->externalId)->toBe('284882215')
        ->and($listing?->country)->toBe('us')
        ->and($listing?->status)->toBe(Listing::OK)
        ->and($row['cells']['name']['value'])->toBe('Facebook')
        ->and($row['cells']['source']['value'])->toBe('App Store');
});
