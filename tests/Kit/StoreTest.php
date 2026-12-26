<?php

/**
 * Tests for the listing library and its uses, in a Teme test site.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use KraftySprouts\ListingCards\Sources\Fetched;
use KraftySprouts\ListingCards\Sources\Parsed;
use KraftySprouts\ListingCards\Store\Listing;
use KraftySprouts\ListingCards\Store\Listings;
use KraftySprouts\ListingCards\Store\Uses;
use Teme\Testing\TemeTestCase;

uses(TemeTestCase::class);

beforeEach(function (): void {
    // Never balafama's own database: the run must be on the plugin's test database.
    expect(DB::connection()->getDatabaseName())->toMatch('/^listing_cards(_[a-z]+)?_test$/');

    $this->plugin(__DIR__.'/../..')->enable();
});

it('creates its two tables when enabled', function (): void {
    expect(Schema::hasTable('listing_cards_listings'))->toBeTrue()
        ->and(Schema::hasTable('listing_cards_uses'))->toBeTrue();
});

it('adds a listing once and finds it again', function (): void {
    $listings = new Listings();
    $parsed = new Parsed('wordpress-plugin', 'akismet', '');

    [$first, $created] = $listings->findOrCreate($parsed);
    [$again, $createdAgain] = $listings->findOrCreate($parsed);

    expect($created)->toBeTrue()
        ->and($createdAgain)->toBeFalse()
        ->and($again->id)->toBe($first->id)
        ->and($first->status)->toBe(Listing::PENDING)
        ->and($first->data)->toBeNull()
        ->and($listings->find($parsed)?->id)->toBe($first->id)
        ->and($listings->byId($first->id)?->externalId)->toBe('akismet')
        ->and($listings->find(new Parsed('wordpress-theme', 'akismet', '')))->toBeNull();
});

it('records a fetch, a failure that keeps the data, and a listing gone', function (): void {
    $listings = new Listings();
    [$listing] = $listings->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));

    $listings->recordFetched($listing->id, new Fetched('Akismet', rating: 4.7));
    $ok = $listings->byId($listing->id);

    $listings->recordFailed($listing->id, 'wordpress.org answered 500.');
    $failed = $listings->byId($listing->id);

    $listings->recordGone($listing->id);
    $gone = $listings->byId($listing->id);

    expect($ok->status)->toBe(Listing::OK)
        ->and($ok->data?->name)->toBe('Akismet')
        ->and($ok->fetchedAt)->not->toBeNull()
        ->and($failed->status)->toBe(Listing::FAILED)
        ->and($failed->error)->toBe('wordpress.org answered 500.')
        ->and($failed->data?->rating)->toBe(4.7)
        ->and($gone->status)->toBe(Listing::GONE)
        ->and($gone->data?->name)->toBe('Akismet');
});

it('keeps a never-fetched listing pending when its first fetch fails', function (): void {
    $listings = new Listings();
    [$listing] = $listings->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));

    $listings->recordFailed($listing->id, 'timed out');

    expect($listings->byId($listing->id)->status)->toBe(Listing::PENDING)
        ->and($listings->byId($listing->id)->error)->toBe('timed out')
        ->and($listings->byId($listing->id)->checkedAt)->not->toBeNull();
});

it('lists stale listings, never-checked first', function (): void {
    $listings = new Listings();
    [$checked] = $listings->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));
    [$never] = $listings->findOrCreate(new Parsed('wordpress-plugin', 'jetpack', ''));
    [$fresh] = $listings->findOrCreate(new Parsed('wordpress-theme', 'astra', ''));
    $listings->recordFetched($checked->id, new Fetched('Akismet'));
    $listings->recordFetched($fresh->id, new Fetched('Astra'));
    DB::table('listing_cards_listings')->where('id', $checked->id)->update(['checked_at' => now()->subDays(2)]);

    $stale = $listings->stale(10, new DateTimeImmutable('-24 hours'));

    expect(array_map(fn (Listing $listing): string => $listing->externalId, $stale))->toBe(['jetpack', 'akismet'])
        ->and($listings->stale(1, new DateTimeImmutable('-24 hours')))->toHaveCount(1);
});

it('keeps one use per listing and item, and replaces an item’s uses', function (): void {
    $listings = new Listings();
    $uses = new Uses();
    [$a] = $listings->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));
    [$b] = $listings->findOrCreate(new Parsed('wordpress-theme', 'astra', ''));

    $uses->replaceFor('item1', [$a->id, $a->id, $b->id]);
    $twice = $uses->countFor($a->id);
    $uses->replaceFor('item2', [$a->id]);
    $uses->replaceFor('item1', [$b->id]);

    expect($twice)->toBe(1)
        ->and($uses->itemsFor($a->id))->toBe(['item2'])
        ->and($uses->itemsFor($b->id))->toBe(['item1']);

    $uses->removeFor('item1');

    expect($uses->countFor($b->id))->toBe(0);
});

it('removes a listing’s uses with it', function (): void {
    $listings = new Listings();
    $uses = new Uses();
    [$a] = $listings->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));
    $uses->replaceFor('item1', [$a->id]);

    $listings->delete($a->id);

    expect($listings->byId($a->id))->toBeNull()
        ->and(DB::table('listing_cards_uses')->count())->toBe(0);
});

it('answers the existing listing when another process added it first, inside a transaction', function (): void {
    $listings = new Listings();
    $parsed = new Parsed('wordpress-plugin', 'akismet', '');
    [$first] = $listings->findOrCreate($parsed);

    // As in the admin's save: one transaction, and the row already there when the insert runs.
    [$again, $created] = DB::transaction(fn (): array => $listings->add($parsed));

    expect($created)->toBeFalse()
        ->and($again->id)->toBe($first->id)
        ->and(DB::table('listing_cards_listings')->count())->toBe(1);
});
