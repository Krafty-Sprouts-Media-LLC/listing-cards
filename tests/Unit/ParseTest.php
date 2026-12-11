<?php

/**
 * Tests for turning a pasted store link into a listing, without the network.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

use KraftySprouts\ListingCards\Sources\Parsed;
use KraftySprouts\ListingCards\Sources\Sources;
use KraftySprouts\ListingCards\Sources\WordPressPlugin;
use KraftySprouts\ListingCards\Sources\WordPressTheme;
use KraftySprouts\ListingCards\Tests\Support\FakeHttp;

function wordPressSources(): Sources
{
    $http = new FakeHttp();

    return new Sources(new WordPressPlugin($http), new WordPressTheme($http));
}

it('reads a wordpress.org plugin link however it was pasted', function (string $link): void {
    expect(wordPressSources()->parse($link, 'us'))->toEqual(new Parsed('wordpress-plugin', 'akismet', ''));
})->with([
    'https://wordpress.org/plugins/akismet/',
    'https://wordpress.org/plugins/akismet',
    'http://WordPress.org/plugins/akismet/#reviews',
    'https://wordpress.org/plugins/akismet/?utm_source=x',
    'https://www.wordpress.org/plugins/akismet/advanced/',
    '  https://wordpress.org/plugins/Akismet/  ',
    'wordpress.org/plugins/akismet/',
    'www.wordpress.org/plugins/akismet',
    'https://de.wordpress.org/plugins/akismet/',
    'fr.wordpress.org/plugins/akismet/',
]);

it('reads a wordpress.org theme link', function (): void {
    expect(wordPressSources()->parse('https://wordpress.org/themes/astra/', 'us'))->toEqual(new Parsed('wordpress-theme', 'astra', ''));
});

it('refuses what is not a single plugin or theme page', function (string $link): void {
    expect(wordPressSources()->parse($link, 'us'))->toBeNull();
})->with([
    'https://wordpress.org/plugins/',
    'https://wordpress.org/plugins/search/seo/',
    'https://wordpress.org/plugins/tags/seo/',
    'https://wordpress.org/plugins/browse/popular/',
    'https://wordpress.org/themes/tags/blog/',
    'https://example.com/plugins/akismet/',
    'https://wordpress.org.evil.example/plugins/akismet/',
    'https://evilwordpress.org/plugins/akismet/',
    'https://a.b.wordpress.org/plugins/akismet/',
    'ftp://wordpress.org/plugins/akismet/',
    'https://wordpress.org/plugins/bad_slug!/',
    'not a link',
    '',
]);

it('builds the store address from the id alone', function (): void {
    $sources = wordPressSources();

    expect($sources->get('wordpress-plugin')->storeUrl('akismet', ''))->toBe('https://wordpress.org/plugins/akismet/')
        ->and($sources->get('wordpress-theme')->storeUrl('astra', ''))->toBe('https://wordpress.org/themes/astra/');
});

it('labels the store button', function (): void {
    $sources = wordPressSources();

    expect($sources->get('wordpress-plugin')->buttonLabel())->toBe('View on WordPress.org')
        ->and($sources->get('wordpress-theme')->buttonLabel())->toBe('View on WordPress.org')
        ->and($sources->get('wordpress-plugin')->label())->toBe('WordPress.org');
});
