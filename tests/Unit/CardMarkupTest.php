<?php

/**
 * Tests for what the Store listing card draws, from stored listings only.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

use KraftySprouts\ListingCards\Card\ListingCard;
use KraftySprouts\ListingCards\Config;
use KraftySprouts\ListingCards\Sources\Fetched;
use KraftySprouts\ListingCards\Sources\Sources;
use KraftySprouts\ListingCards\Sources\WordPressPlugin;
use KraftySprouts\ListingCards\Sources\WordPressTheme;
use KraftySprouts\ListingCards\Store\Listing;
use KraftySprouts\ListingCards\Tests\Support\FakeHttp;
use KraftySprouts\ListingCards\Tests\Support\FakeSettings;
use KraftySprouts\ListingCards\Tests\Support\MemoryListings;
use Teme\Contracts\Cards\CardInstance;
use Teme\Contracts\Cards\CardRegion;

const AKISMET = 'https://wordpress.org/plugins/akismet/';

function akismetData(array $changes = []): Fetched
{
    return Fetched::fromArray(array_merge([
        'name' => 'Akismet Anti-spam: Spam Protection',
        'developer' => 'Automattic',
        'iconUrl' => 'https://ps.w.org/akismet/assets/icon-256x256.png',
        'rating' => 4.7,
        'ratingCount' => 1187,
        'price' => 'Free',
        'installs' => '5,000,000+',
        'summary' => 'The best anti-spam protection.',
        'screenshots' => ['https://ps.w.org/a/1.png', 'https://ps.w.org/a/2.png', 'https://ps.w.org/a/3.png', 'https://ps.w.org/a/4.png'],
    ], $changes));
}

function akismetListing(string $status = 'ok', ?Fetched $data = null): Listing
{
    return new Listing('01jabc', 'wordpress-plugin', 'akismet', '', $data ?? akismetData(), $status, null, null, null);
}

/**
 * @param  array<string, mixed>  $values
 * @param  array<string, mixed>  $settings
 */
function drawCard(array $values, ?Listing $listing = null, array $settings = []): string
{
    $http = new FakeHttp();
    $card = new ListingCard(
        $listing === null ? new MemoryListings() : new MemoryListings($listing),
        new Sources(new WordPressPlugin($http), new WordPressTheme($http)),
        new Config(new FakeSettings($settings)),
    );

    return $card->render(new CardInstance('node1', $values, new CardRegion('', ''), 'en'));
}

it('draws nothing for a link no store reads', function (array $values): void {
    expect(drawCard($values))->toBe('');
})->with([
    'a foreign link' => [['link' => 'https://example.com/x']],
    'no link' => [[]],
    'a link that is not text' => [['link' => ['x']]],
]);

it('draws a plain store link before the listing is fetched', function (): void {
    expect(drawCard(['link' => AKISMET]))
        ->toBe('<a class="lc-fallback" href="https://wordpress.org/plugins/akismet/" rel="nofollow noopener" target="_blank">View akismet on WordPress.org</a>');
});

it('names the listing in the plain link once it has a name', function (): void {
    expect(drawCard(['link' => AKISMET], akismetListing('pending')))
        ->toContain('>View Akismet Anti-spam: Spam Protection on WordPress.org</a>');
});

it('keeps the plain link in the same tab when the site asks', function (): void {
    expect(drawCard(['link' => AKISMET], null, ['new_tab' => false]))->not->toContain('target=');
});

it('draws a compact card', function (): void {
    $html = drawCard(['link' => AKISMET], akismetListing());

    expect($html)->toStartWith('<article class="lc-card lc-compact lc-wordpress-plugin">')
        ->and($html)->toContain('<img class="lc-icon" src="https://ps.w.org/akismet/assets/icon-256x256.png" width="64" height="64" loading="lazy" alt="">')
        ->and($html)->toContain('<h3 class="lc-name">Akismet Anti-spam: Spam Protection</h3>')
        ->and($html)->toContain('Automattic')
        ->and($html)->toContain('<span class="lc-rating" aria-label="Rated 4.7 out of 5 from 1,187 ratings">')
        ->and($html)->toContain('5,000,000+')
        ->and($html)->toContain('Free')
        ->and($html)->toContain('<a class="lc-button" href="https://wordpress.org/plugins/akismet/" rel="nofollow noopener" target="_blank">View on WordPress.org</a>')
        ->and($html)->not->toContain('lc-summary')
        ->and($html)->not->toContain('lc-shot');
});

it('uses the editor’s button label', function (): void {
    expect(drawCard(['link' => AKISMET, 'button' => 'Get <it> free'], akismetListing()))
        ->toContain('>Get &lt;it&gt; free</a>');
});

it('adds the summary and three screenshots in the full style', function (): void {
    $html = drawCard(['link' => AKISMET, 'style' => 'full'], akismetListing());

    expect($html)->toStartWith('<article class="lc-card lc-full lc-wordpress-plugin">')
        ->and($html)->toContain('<p class="lc-summary">The best anti-spam protection.</p>')
        ->and(substr_count($html, 'class="lc-shot"'))->toBe(3);
});

it('treats an unknown style as compact', function (): void {
    expect(drawCard(['link' => AKISMET, 'style' => 'huge'], akismetListing()))->toStartWith('<article class="lc-card lc-compact ');
});

it('keeps drawing the last good data after a failed refresh', function (): void {
    expect(drawCard(['link' => AKISMET], akismetListing('failed')))->toContain('class="lc-button"');
});

it('says a listing is gone instead of offering the button', function (): void {
    $html = drawCard(['link' => AKISMET], akismetListing('gone'));

    expect($html)->toContain('<span class="lc-gone">No longer available on WordPress.org</span>')
        ->and($html)->toContain('<h3 class="lc-name">')
        ->and($html)->not->toContain('lc-button');
});

it('leaves out what the store did not give', function (): void {
    $html = drawCard(['link' => AKISMET], akismetListing('ok', akismetData(['iconUrl' => null, 'rating' => null, 'ratingCount' => null, 'installs' => null, 'developer' => null])));

    expect($html)->not->toContain('<img')
        ->and($html)->not->toContain('lc-rating')
        ->and($html)->not->toContain('(0)')
        ->and($html)->toContain('<h3 class="lc-name">');
});

it('escapes store text', function (): void {
    $html = drawCard(['link' => AKISMET], akismetListing('ok', akismetData(['name' => '<script>alert(1)</script>', 'developer' => '"Eve"'])));

    expect($html)->not->toContain('<script>')
        ->and($html)->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->and($html)->toContain('&quot;Eve&quot;');
});
