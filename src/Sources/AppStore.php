<?php

/**
 * The Apple App Store as a source of listings.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.2.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

use JsonException;
use Teme\Contracts\Http\AnswerTooLarge;
use Teme\Contracts\Http\HostRefused;
use Teme\Contracts\Http\OutboundHttp;
use Teme\Contracts\Http\RequestFailed;

/**
 * The Apple App Store: reads an app's numeric id from its `apps.apple.com`
 * link, and fetches the app from Apple's public lookup API in the site's
 * store country, so prices and names are that country's.
 *
 * @since 0.2.0
 */
final class AppStore implements Source
{
    use ReadsStoreText;

    public function __construct(private OutboundHttp $http) {}

    public function key(): string
    {
        return 'app-store';
    }

    public function label(): string
    {
        return 'App Store';
    }

    public function buttonLabel(): string
    {
        return __('View on App Store');
    }

    public function usesCountry(): bool
    {
        return true;
    }

    public function parse(string $link): ?string
    {
        $link = trim($link);

        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $link) !== 1) {
            $link = 'https://'.$link;
        }

        $parts = parse_url($link);

        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }

        if (! in_array(strtolower($parts['host'] ?? ''), ['apps.apple.com', 'itunes.apple.com'], true)) {
            return null;
        }

        // /{cc}/app/{name}/id{digits}, /app/{name}/id{digits} or /app/id{digits}: an app's page, never a developer's.
        return preg_match('#^(?:/[a-z]{2})?/app/(?:[^/]+/)?id(\d{1,15})/?$#i', $parts['path'] ?? '', $match) === 1 ? $match[1] : null;
    }

    public function storeUrl(string $id, string $country): string
    {
        return 'https://apps.apple.com/'.rawurlencode($country !== '' ? $country : 'us').'/app/id'.rawurlencode($id);
    }

    public function fetch(string $id, string $country): Fetched
    {
        try {
            $answer = $this->http->get('https://itunes.apple.com/lookup?id='.rawurlencode($id).'&country='.rawurlencode($country !== '' ? $country : 'us').'&entity=software', ['Accept' => 'application/json'], 10);
        } catch (RequestFailed|HostRefused|AnswerTooLarge $failure) {
            throw new FetchFailed($failure->getMessage(), 0, $failure);
        }

        try {
            $data = json_decode($answer->body, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $data = null;
        }

        if ($answer->status !== 200 || ! is_array($data)) {
            throw new FetchFailed(sprintf('The App Store answered %d with no listing.', $answer->status));
        }

        $app = is_array($data['results'][0] ?? null) ? $data['results'][0] : null;

        if (($data['resultCount'] ?? 0) === 0 || $app === null || ! is_string($app['trackName'] ?? null)) {
            throw new Gone('The App Store has no app '.$id.' in '.$country.'.');
        }

        $screenshots = is_array($app['screenshotUrls'] ?? null) && $app['screenshotUrls'] !== [] ? $app['screenshotUrls'] : ($app['ipadScreenshotUrls'] ?? []);
        $count = $app['userRatingCount'] ?? null;

        return new Fetched(
            name: self::plain($app['trackName']) ?? $id,
            developer: self::plain($app['sellerName'] ?? $app['artistName'] ?? null),
            iconUrl: self::image($app['artworkUrl512'] ?? $app['artworkUrl100'] ?? null),
            rating: is_numeric($app['averageUserRating'] ?? null) && is_numeric($count) && (int) $count > 0 ? round((float) $app['averageUserRating'], 1) : null,
            ratingCount: self::ratingCount($count),
            price: self::plain($app['formattedPrice'] ?? null) ?? (($app['price'] ?? null) === 0 || ($app['price'] ?? null) === 0.0 ? __('Free') : null),
            category: self::plain($app['primaryGenreName'] ?? null),
            version: self::plain($app['version'] ?? null),
            updatedAt: self::date($app['currentVersionReleaseDate'] ?? null),
            summary: self::plain($app['description'] ?? null, self::SUMMARY_LENGTH),
            screenshots: array_slice(array_values(array_filter(array_map(self::image(...), is_array($screenshots) ? $screenshots : []))), 0, self::SCREENSHOTS),
        );
    }
}
