<?php

/**
 * What wordpress.org's plugin and theme directories share.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

use Teme\Contracts\Http\OutboundHttp;

/**
 * What the plugin and theme directories on wordpress.org share: their links
 * are `wordpress.org/{plugins|themes}/{slug}/`, and their data has no country.
 *
 * @since 0.1.0
 */
abstract class WordPressOrg implements Source
{
    /** The directory words that aren't a slug, such as `/plugins/tags/`. */
    private const array NOT_SLUGS = ['browse', 'tags', 'tag', 'search', 'author', 'commercial', 'developers', 'filter', 'info', 'about'];

    public function __construct(protected OutboundHttp $http) {}

    /** The directory's path segment: `plugins` or `themes`. */
    abstract protected function directory(): string;

    public function label(): string
    {
        return 'WordPress.org';
    }

    public function buttonLabel(): string
    {
        return __('View on WordPress.org');
    }

    public function usesCountry(): bool
    {
        return false;
    }

    public function parse(string $link): ?string
    {
        $parts = parse_url(trim($link));

        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }

        if (! in_array(strtolower($parts['host'] ?? ''), ['wordpress.org', 'www.wordpress.org'], true)) {
            return null;
        }

        $segments = array_values(array_filter(explode('/', $parts['path'] ?? ''), static fn (string $part): bool => $part !== ''));

        if (count($segments) < 2 || strtolower($segments[0]) !== $this->directory()) {
            return null;
        }

        $slug = strtolower($segments[1]);

        return preg_match('/^[a-z0-9-]{1,200}$/', $slug) === 1 && ! in_array($slug, self::NOT_SLUGS, true) ? $slug : null;
    }

    public function storeUrl(string $id, string $country): string
    {
        return 'https://wordpress.org/'.$this->directory().'/'.rawurlencode($id).'/';
    }
}
