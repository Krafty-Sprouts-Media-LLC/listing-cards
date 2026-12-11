<?php

/**
 * Tests for the App Store source: reading its links and its lookup answers.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.2.0
 */

declare(strict_types=1);

use KraftySprouts\ListingCards\Sources\AppStore;
use KraftySprouts\ListingCards\Sources\FetchFailed;
use KraftySprouts\ListingCards\Sources\Gone;
use KraftySprouts\ListingCards\Sources\Parsed;
use KraftySprouts\ListingCards\Sources\Sources;
use KraftySprouts\ListingCards\Sources\WordPressPlugin;
use KraftySprouts\ListingCards\Tests\Support\FakeHttp;

const LOOKUP = 'https://itunes.apple.com/lookup';

function appStoreAnswer(string $name): string
{
    return (string) file_get_contents(__DIR__.'/../Fixtures/'.$name.'.json');
}

it('reads an App Store link however it was pasted, in the site’s store country', function (string $link): void {
    $sources = new Sources(new WordPressPlugin(new FakeHttp()), new AppStore(new FakeHttp()));

    expect($sources->parse($link, 'GB'))->toEqual(new Parsed('app-store', '284882215', 'gb'));
})->with([
    'https://apps.apple.com/us/app/facebook/id284882215',
    'https://apps.apple.com/us/app/facebook/id284882215?uo=4',
    'https://apps.apple.com/app/id284882215',
    'apps.apple.com/gb/app/facebook/id284882215',
    'https://itunes.apple.com/us/app/facebook/id284882215?mt=8',
    'https://apps.apple.com/us/app/facebook/id284882215?platform=ipad',
    'https://APPS.apple.com/US/app/Facebook/ID284882215',
]);

it('refuses what is not one app’s page', function (string $link): void {
    expect(new AppStore(new FakeHttp())->parse($link))->toBeNull();
})->with([
    'https://apps.apple.com/us/developer/meta-platforms-inc/id284882218',
    'https://apps.apple.com/us/app/facebook',
    'https://apps.apple.com/us/app/facebook/idabc',
    'https://apple.com/app/id284882215',
    'https://apps.apple.com.evil.example/app/id284882215',
    'https://play.google.com/store/apps/details?id=com.facebook.katana',
]);

it('names its store and builds the app’s address in the store country', function (): void {
    $store = new AppStore(new FakeHttp());

    expect($store->key())->toBe('app-store')
        ->and($store->label())->toBe('App Store')
        ->and($store->buttonLabel())->toBe('View on App Store')
        ->and($store->usesCountry())->toBeTrue()
        ->and($store->storeUrl('284882215', 'gb'))->toBe('https://apps.apple.com/gb/app/id284882215');
});

it('asks Apple’s lookup for the one app in the store country', function (): void {
    $http = new FakeHttp()->answer(LOOKUP, 200, appStoreAnswer('appstore-facebook'));

    new AppStore($http)->fetch('284882215', 'gb');

    expect($http->sent())->toBe(['https://itunes.apple.com/lookup?id=284882215&country=gb&entity=software']);
});

it('maps a free app', function (): void {
    $http = new FakeHttp()->answer(LOOKUP, 200, appStoreAnswer('appstore-facebook'));

    $fetched = new AppStore($http)->fetch('284882215', 'us');

    expect($fetched->name)->toBe('Facebook')
        ->and($fetched->developer)->toBe('Meta Platforms, Inc.')
        ->and($fetched->iconUrl)->toStartWith('https://is1-ssl.mzstatic.com/')->toEndWith('512x512bb.jpg')
        ->and($fetched->rating)->toBe(4.5)
        ->and($fetched->ratingCount)->toBe(29658195)
        ->and($fetched->price)->toBe('Free')
        ->and($fetched->category)->toBe('Social Networking')
        ->and($fetched->version)->toBe('590.0.0')
        ->and($fetched->updatedAt)->toBe('2026-12-08')
        ->and($fetched->installs)->toBeNull()
        ->and(mb_strlen((string) $fetched->summary))->toBeLessThanOrEqual(300)
        ->and($fetched->screenshots)->toHaveCount(5)
        ->and($fetched->screenshots[0])->toStartWith('https://');
});

it('maps a paid app, falls back to the smaller icon, and uses iPad screenshots when there are no iPhone ones', function (): void {
    $http = new FakeHttp()->answer(LOOKUP, 200, appStoreAnswer('appstore-paid'));

    $fetched = new AppStore($http)->fetch('1234567890', 'us');

    expect($fetched->price)->toBe('$4.99')
        ->and($fetched->iconUrl)->toStartWith('https://')->not->toEndWith('512x512bb.jpg')
        ->and($fetched->rating)->toBe(4.0)
        ->and($fetched->summary)->toBe('Offline topo maps & trail guidance.')
        ->and($fetched->screenshots)->toHaveCount(4);
});

it('treats an app the lookup doesn’t know as gone', function (): void {
    $http = new FakeHttp()->answer(LOOKUP, 200, '{"resultCount":0,"results":[]}');

    new AppStore($http)->fetch('1', 'us');
})->throws(Gone::class);

it('treats a server error or an unreadable answer as a failure', function (int $status, string $body): void {
    $http = new FakeHttp()->answer(LOOKUP, $status, $body);

    new AppStore($http)->fetch('284882215', 'us');
})->with([
    'a 503' => [503, 'Service Unavailable'],
    'not JSON' => [200, '<html>'],
])->throws(FetchFailed::class);
