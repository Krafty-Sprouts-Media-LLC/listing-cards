<?php

/**
 * Tests for adding a published article's store links to the library.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

foreach (['FakeHttp', 'FakeSettings', 'FakeJobs', 'FakeJobContext', 'FakeBodies'] as $support) {
    require_once __DIR__.'/../Support/'.$support.'.php';
}

use Illuminate\Support\Facades\DB;
use KraftySprouts\ListingCards\Config;
use KraftySprouts\ListingCards\Jobs\SyncItem;
use KraftySprouts\ListingCards\Sources\Parsed;
use KraftySprouts\ListingCards\Sources\Sources;
use KraftySprouts\ListingCards\Sources\WordPressPlugin;
use KraftySprouts\ListingCards\Sources\WordPressTheme;
use KraftySprouts\ListingCards\Store\Listing;
use KraftySprouts\ListingCards\Store\Listings;
use KraftySprouts\ListingCards\Store\Uses;
use KraftySprouts\ListingCards\Tests\Support\FakeBodies;
use KraftySprouts\ListingCards\Tests\Support\FakeHttp;
use KraftySprouts\ListingCards\Tests\Support\FakeJobContext;
use KraftySprouts\ListingCards\Tests\Support\FakeJobs;
use KraftySprouts\ListingCards\Tests\Support\FakeSettings;
use App\Domain\Contents\Operations\Input\ContentActionInput;
use App\Domain\Contents\Operations\RestoreContent;
use Teme\Testing\Acting;
use Teme\Testing\TemeTestCase;

uses(TemeTestCase::class);

const AKISMET_LINK = 'https://wordpress.org/plugins/akismet/';
const ASTRA_LINK = 'https://wordpress.org/themes/astra/';

beforeEach(function (): void {
    // Never balafama's own database: the run must be on the plugin's test database.
    expect(DB::connection()->getDatabaseName())->toMatch('/^listing_cards(_[a-z]+)?_test$/');

    $this->plugin(__DIR__.'/../..')->enable();
    $this->bodies = new FakeBodies();
    $this->jobs = new FakeJobs();
    $http = new FakeHttp();
    $this->sync = new SyncItem($this->bodies, new Sources(new WordPressPlugin($http), new WordPressTheme($http)), new Config(new FakeSettings()), new Listings(), new Uses(), $this->jobs);
});

it('adds an article’s links to the library and queues a fetch for each new one', function (): void {
    $this->bodies->documents['item1'] = FakeBodies::withCards([AKISMET_LINK, ASTRA_LINK, 'https://example.com/nope', AKISMET_LINK]);

    $this->sync->handle(new FakeJobContext(['item' => 'item1']));

    $akismet = new Listings()->find(new Parsed('wordpress-plugin', 'akismet', ''));
    $astra = new Listings()->find(new Parsed('wordpress-theme', 'astra', ''));

    expect(DB::table('listing_cards_listings')->count())->toBe(2)
        ->and($akismet?->status)->toBe(Listing::PENDING)
        ->and($astra?->status)->toBe(Listing::PENDING)
        ->and($this->jobs->payloads('fetch-listing'))->toBe([['listing' => $akismet->id], ['listing' => $astra->id]])
        ->and(new Uses()->itemsFor($akismet->id))->toBe(['item1'])
        ->and(new Uses()->itemsFor($astra->id))->toBe(['item1']);
});

it('drops a removed card’s use when the article is published again, and fetches nothing it has', function (): void {
    $this->bodies->documents['item1'] = FakeBodies::withCards([AKISMET_LINK, ASTRA_LINK]);
    $this->sync->handle(new FakeJobContext(['item' => 'item1']));
    $this->jobs->queued = [];

    $this->bodies->documents['item1'] = FakeBodies::withCards([AKISMET_LINK]);
    $this->sync->handle(new FakeJobContext(['item' => 'item1']));

    $astra = new Listings()->find(new Parsed('wordpress-theme', 'astra', ''));

    expect(new Uses()->countFor($astra->id))->toBe(0)
        ->and($this->jobs->queued)->toBe([]);
});

it('keeps one listing for the same link in two articles', function (): void {
    $this->bodies->documents['item1'] = FakeBodies::withCards([AKISMET_LINK]);
    $this->bodies->documents['item2'] = FakeBodies::withCards(['http://WordPress.org/plugins/akismet/#reviews']);

    $this->sync->handle(new FakeJobContext(['item' => 'item1']));
    $this->sync->handle(new FakeJobContext(['item' => 'item2']));

    $akismet = new Listings()->find(new Parsed('wordpress-plugin', 'akismet', ''));

    expect(DB::table('listing_cards_listings')->count())->toBe(1)
        ->and(new Uses()->itemsFor($akismet->id))->toBe(['item1', 'item2'])
        ->and($this->jobs->payloads('fetch-listing'))->toHaveCount(1);
});

it('forgets an article it can no longer read', function (): void {
    $this->bodies->documents['item1'] = FakeBodies::withCards([AKISMET_LINK]);
    $this->sync->handle(new FakeJobContext(['item' => 'item1']));

    unset($this->bodies->documents['item1']);
    $this->sync->handle(new FakeJobContext(['item' => 'item1']));

    $akismet = new Listings()->find(new Parsed('wordpress-plugin', 'akismet', ''));

    expect(new Uses()->countFor($akismet->id))->toBe(0);
});

it('runs the sync when an article is published', function (): void {
    $draft = $this->draft('A review with no cards');
    [$listing] = new Listings()->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));
    new Uses()->replaceFor($draft->id, [$listing->id]);

    $this->publish($draft);

    // The published body has no cards, so the sync the hook queued leaves the article no uses.
    expect(new Uses()->countFor($listing->id))->toBe(0);
});

it('forgets an article’s uses when it is unpublished or trashed', function (string $how): void {
    $item = $this->publish('A review');
    [$listing] = new Listings()->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));
    new Uses()->replaceFor($item->id, [$listing->id]);

    $how === 'trash' ? $this->trash($item) : $this->unpublish($item);

    expect(new Uses()->countFor($listing->id))->toBe(0);
})->with(['unpublish', 'trash']);

it('records the article’s uses before it queues a listing’s first fetch', function (): void {
    $this->bodies->documents['item1'] = FakeBodies::withCards([AKISMET_LINK]);
    $seen = [];
    $this->jobs->onQueue = function (string $key, array $payload) use (&$seen): void {
        $seen[] = new Uses()->itemsFor((string) $payload['listing']);
    };

    $this->sync->handle(new FakeJobContext(['item' => 'item1']));

    // A fetch that finishes at once must find the article, or its page is never purged.
    expect($seen)->toBe([['item1']]);
});

it('syncs an article again when it is restored from the trash', function (): void {
    $item = $this->publish('A review');
    $editor = $this->person('editor');
    $this->trash($item, $editor);
    [$listing] = new Listings()->findOrCreate(new Parsed('wordpress-plugin', 'akismet', ''));
    new Uses()->replaceFor($item->id, [$listing->id]);

    new Acting()->as($editor, fn (): mixed => app(RestoreContent::class)->execute(new ContentActionInput($item->id, (string) $editor->id)), 'Restoring');

    // The restored body has no cards, so the sync the restore queued leaves the article no uses.
    expect(new Uses()->countFor($listing->id))->toBe(0);
});
