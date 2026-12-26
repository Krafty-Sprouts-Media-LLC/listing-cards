<?php

/**
 * Tests for fetching listings and the daily refresh.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

foreach (['FakeHttp', 'FakeJobs', 'FakeJobContext', 'SpyCardsChanged'] as $support) {
    require_once __DIR__.'/../Support/'.$support.'.php';
}

use Illuminate\Support\Facades\DB;
use KraftySprouts\ListingCards\Jobs\FetchListing;
use KraftySprouts\ListingCards\Jobs\RefreshListings;
use KraftySprouts\ListingCards\Sources\FetchFailed;
use KraftySprouts\ListingCards\Sources\Fetched;
use KraftySprouts\ListingCards\Sources\Parsed;
use KraftySprouts\ListingCards\Sources\Sources;
use KraftySprouts\ListingCards\Sources\WordPressPlugin;
use KraftySprouts\ListingCards\Sources\WordPressTheme;
use KraftySprouts\ListingCards\Store\Listing;
use KraftySprouts\ListingCards\Store\Listings;
use KraftySprouts\ListingCards\Store\Uses;
use KraftySprouts\ListingCards\Tests\Support\FakeHttp;
use KraftySprouts\ListingCards\Tests\Support\FakeJobContext;
use KraftySprouts\ListingCards\Tests\Support\FakeJobs;
use KraftySprouts\ListingCards\Tests\Support\SpyCardsChanged;
use Teme\Testing\JobRun;
use Teme\Testing\TemeTestCase;

uses(TemeTestCase::class);

const API = 'https://api.wordpress.org/plugins/info/1.2/';

function akismetAnswer(): string
{
    return (string) file_get_contents(__DIR__.'/../Fixtures/wp-plugin-akismet.json');
}

beforeEach(function (): void {
    // Never balafama's own database: the run must be on the plugin's test database.
    expect(DB::connection()->getDatabaseName())->toMatch('/^listing_cards(_[a-z]+)?_test$/');

    $this->plugin = $this->plugin(__DIR__.'/../..')->enable(agreeHosts: true);
    $this->http = new FakeHttp();
    $this->changed = new SpyCardsChanged();
    $this->fetch = new FetchListing(new Sources(new WordPressPlugin($this->http), new WordPressTheme($this->http)), new Listings(), new Uses(), $this->changed);
    [$this->listing] = new Listings()->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));
    new Uses()->replaceFor('item1', [$this->listing->id]);
});

it('stores what the store answers and purges the articles that show it', function (): void {
    $this->http->answer(API, 200, akismetAnswer());

    $this->fetch->handle(new FakeJobContext(['listing' => $this->listing->id]));

    $listing = new Listings()->byId($this->listing->id);

    expect($listing->status)->toBe(Listing::OK)
        ->and($listing->data?->name)->toBe('Akismet Anti-spam: Spam Protection')
        ->and($this->changed->calls)->toBe([['item1']]);
});

it('takes the listing from a row action’s payload too', function (): void {
    $this->http->answer(API, 200, akismetAnswer());

    $this->fetch->handle(new FakeJobContext(['action' => 'refresh', 'record' => $this->listing->id]));

    expect(new Listings()->byId($this->listing->id)->status)->toBe(Listing::OK);
});

it('marks a listing the store no longer has as gone', function (): void {
    $this->http->answer(API, 404, '{"error":"Plugin not found."}');

    $this->fetch->handle(new FakeJobContext(['listing' => $this->listing->id]));

    expect(new Listings()->byId($this->listing->id)->status)->toBe(Listing::GONE)
        ->and($this->changed->calls)->toBe([['item1']]);
});

it('keeps the old data and asks to be tried again when the store fails', function (): void {
    new Listings()->recordFetched($this->listing->id, new Fetched('Akismet'));
    $this->http->answer(API, 500, 'Bad gateway');

    expect(fn () => $this->fetch->handle(new FakeJobContext(['listing' => $this->listing->id], attempt: 1)))->toThrow(FetchFailed::class);

    $listing = new Listings()->byId($this->listing->id);

    expect($listing->status)->toBe(Listing::FAILED)
        ->and($listing->data?->name)->toBe('Akismet')
        ->and($listing->error)->toContain('500')
        ->and($this->changed->calls)->toBe([]);
});

it('stops asking to be tried again on the last try', function (): void {
    $this->http->answer(API, 500, 'Bad gateway');

    $this->fetch->handle(new FakeJobContext(['listing' => $this->listing->id], attempt: FetchListing::TRIES));

    expect(new Listings()->byId($this->listing->id)->status)->toBe(Listing::PENDING);
});

it('does nothing for a listing that was deleted', function (): void {
    $this->fetch->handle(new FakeJobContext(['listing' => 'nosuchlisting00000000000000']));

    expect($this->http->sent())->toBe([]);
});

it('runs as the plugin’s fetch-listing job', function (): void {
    $item = $this->publish('A review');
    new Uses()->replaceFor($item->id, [$this->listing->id]);
    new Uses()->removeFor('item1');
    $this->outbound()->answer('api.wordpress.org', 200, akismetAnswer());

    $run = $this->plugin->runJob('fetch-listing', ['listing' => $this->listing->id]);

    expect($run->state)->toBe(JobRun::FINISHED)
        ->and($run->message)->toBe('Fetched akismet.')
        ->and(new Listings()->byId($this->listing->id)->status)->toBe(Listing::OK);
});

it('queues a fetch, a second apart, for each listing not checked in a day', function (): void {
    $listings = new Listings();
    [$old] = $listings->findOrCreate(new Parsed('wordpress-plugin', 'jetpack', ''));
    [$fresh] = $listings->findOrCreate(new Parsed('wordpress-theme', 'astra', ''));
    $listings->recordFetched($old->id, new Fetched('Jetpack'));
    $listings->recordFetched($fresh->id, new Fetched('Astra'));
    DB::table('listing_cards_listings')->where('id', $old->id)->update(['checked_at' => now()->subDays(2)]);
    $jobs = new FakeJobs();

    new RefreshListings($listings, $jobs)->handle(new FakeJobContext([]));

    expect(array_column($jobs->queued, 'payload'))->toBe([['listing' => $this->listing->id], ['listing' => $old->id]])
        ->and(array_map(fn (array $job): int => $job['options']->delaySeconds, $jobs->queued))->toBe([0, 1])
        ->and($jobs->queued[0]['options']->uniqueKey)->toBe('fetch-'.$this->listing->id);
});
