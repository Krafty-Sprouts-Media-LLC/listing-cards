<?php

/**
 * Tests for fetching a listing's details from wordpress.org.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

use KraftySprouts\ListingCards\Sources\FetchFailed;
use KraftySprouts\ListingCards\Sources\Gone;
use KraftySprouts\ListingCards\Sources\WordPressPlugin;
use KraftySprouts\ListingCards\Sources\WordPressTheme;
use KraftySprouts\ListingCards\Tests\Support\FakeHttp;

const PLUGINS_API = 'https://api.wordpress.org/plugins/info/1.2/';
const THEMES_API = 'https://api.wordpress.org/themes/info/1.2/';

function storeAnswer(string $name): string
{
    return (string) file_get_contents(__DIR__.'/../Fixtures/'.$name.'.json');
}

it('maps a plugin', function (): void {
    $http = new FakeHttp()->answer(PLUGINS_API, 200, storeAnswer('wp-plugin-akismet'));

    $fetched = new WordPressPlugin($http)->fetch('akismet', '');

    expect($fetched->name)->toBe('Akismet Anti-spam: Spam Protection')
        ->and($fetched->developer)->toBe('Automattic')
        ->and($fetched->iconUrl)->toBe('https://ps.w.org/akismet/assets/icon-256x256.png?rev=2818463')
        ->and($fetched->rating)->toBe(4.7)
        ->and($fetched->ratingCount)->toBe(1187)
        ->and($fetched->price)->toBe('Free')
        ->and($fetched->installs)->toBe('5,000,000+')
        ->and($fetched->version)->toBe('5.7.2')
        ->and($fetched->updatedAt)->toBe('2026-12-08')
        ->and($fetched->summary)->toStartWith('The best anti-spam protection')
        ->and($fetched->screenshots)->toHaveCount(5)
        ->and($fetched->screenshots[0])->toBe('https://ps.w.org/akismet/assets/screenshot-1.png?rev=1');
});

it('asks the plugin API for the one slug with a timeout', function (): void {
    $http = new FakeHttp()->answer(PLUGINS_API, 200, storeAnswer('wp-plugin-akismet'));

    new WordPressPlugin($http)->fetch('akismet', '');

    expect($http->sent())->toHaveCount(1)
        ->and($http->sent()[0])->toStartWith(PLUGINS_API.'?action=plugin_information&request[slug]=akismet&')
        ->and($http->sent()[0])->toContain('request[fields][icons]=1');
});

it('maps a theme', function (): void {
    $http = new FakeHttp()->answer(THEMES_API, 200, storeAnswer('wp-theme-astra'));

    $fetched = new WordPressTheme($http)->fetch('astra', '');

    expect($fetched->name)->toBe('Astra')
        ->and($fetched->developer)->toBe('Brainstorm Force')
        ->and($fetched->iconUrl)->toBe('https://ts.w.org/wp-content/themes/astra/screenshot.jpg?ver=4.14.4')
        ->and($fetched->rating)->toBe(4.9)
        ->and($fetched->ratingCount)->toBe(6566)
        ->and($fetched->price)->toBe('Free')
        ->and($fetched->updatedAt)->toBe('2026-12-08')
        ->and($fetched->summary)->toStartWith('The Astra WordPress theme is lightning-fast')
        ->and(mb_strlen((string) $fetched->summary))->toBeLessThanOrEqual(300)
        ->and($fetched->screenshots)->toBe([]);
});

it('leaves missing fields null', function (): void {
    $http = new FakeHttp()->answer(PLUGINS_API, 200, storeAnswer('wp-plugin-sparse'));

    $fetched = new WordPressPlugin($http)->fetch('tiny-helper', '');

    expect($fetched->name)->toBe('Tiny Helper')
        ->and($fetched->iconUrl)->toBeNull()
        ->and($fetched->rating)->toBeNull()
        ->and($fetched->ratingCount)->toBeNull()
        ->and($fetched->installs)->toBeNull()
        ->and($fetched->summary)->toBeNull()
        ->and($fetched->screenshots)->toBe([]);
});

it('strips markup from store text', function (): void {
    $http = new FakeHttp()->answer(PLUGINS_API, 200, storeAnswer('wp-plugin-markup'));

    $fetched = new WordPressPlugin($http)->fetch('bold', '');

    expect($fetched->name)->toBe('Bold Plugin')
        ->and($fetched->developer)->toBe('Eve')
        ->and($fetched->summary)->toBe('Does bold things & more.');
});

it('treats not found as gone', function (int $status, string $body): void {
    $http = new FakeHttp()->answer(PLUGINS_API, $status, $body);

    new WordPressPlugin($http)->fetch('no-such-plugin', '');
})->with([
    'a 404' => [404, '{"error":"Plugin not found."}'],
    'an error in a 200' => [200, '{"error":"Plugin not found."}'],
])->throws(Gone::class);

it('treats a server error as a failure', function (): void {
    $http = new FakeHttp()->answer(PLUGINS_API, 500, 'Bad gateway');

    new WordPressPlugin($http)->fetch('akismet', '');
})->throws(FetchFailed::class);

it('treats an answer it cannot read as a failure', function (): void {
    $http = new FakeHttp()->answer(PLUGINS_API, 200, '<html>maintenance</html>');

    new WordPressPlugin($http)->fetch('akismet', '');
})->throws(FetchFailed::class);

it('treats a refused or failed request as a failure', function (): void {
    new WordPressPlugin(new FakeHttp())->fetch('akismet', '');
})->throws(FetchFailed::class);
