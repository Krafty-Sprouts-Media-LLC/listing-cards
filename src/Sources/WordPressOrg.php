<?php

/**
 * What wordpress.org's plugin and theme directories share.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

use JsonException;
use Teme\Contracts\Http\HostRefused;
use Teme\Contracts\Http\OutboundHttp;
use Teme\Contracts\Http\RequestFailed;

/**
 * What the plugin and theme directories on wordpress.org share: their links
 * are `wordpress.org/{plugins|themes}/{slug}/`, and their data has no country.
 *
 * @since 0.1.0
 */
abstract class WordPressOrg implements Source
{
    use ReadsStoreText;

    /** The directory words that aren't a slug, such as `/plugins/tags/`. */
    private const array NOT_SLUGS = ['browse', 'tags', 'tag', 'search', 'author', 'commercial', 'developers', 'filter', 'info', 'about'];

    public function __construct(protected OutboundHttp $http) {}

    /**
     * The directory API's answer for one slug, decoded.
     *
     * @return array<string, mixed>
     *
     * @throws Gone when the directory says the slug doesn't exist
     * @throws FetchFailed when the API couldn't be read or answered nonsense
     */
    protected function ask(string $url): array
    {
        try {
            $answer = $this->http->get($url, ['Accept' => 'application/json'], 10);
        } catch (RequestFailed|HostRefused $failure) {
            throw new FetchFailed($failure->getMessage(), 0, $failure);
        }

        try {
            $data = json_decode($answer->body, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $data = null;
        }

        if (is_array($data) && isset($data['error']) && ($answer->status === 404 || $answer->status === 200)) {
            throw new Gone(is_string($data['error']) ? $data['error'] : 'Not found.');
        }

        if ($answer->status === 404) {
            throw new Gone('Not found.');
        }

        if ($answer->status !== 200 || ! is_array($data) || ! is_string($data['name'] ?? null)) {
            throw new FetchFailed(sprintf('wordpress.org answered %d with no listing.', $answer->status));
        }

        return $data;
    }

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
        $link = trim($link);

        // Editors often paste a link without its scheme: wordpress.org/plugins/x/.
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $link) !== 1) {
            $link = 'https://'.$link;
        }

        $parts = parse_url($link);

        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }

        // wordpress.org itself, www., or one locale site such as de. or pt-br.
        if (preg_match('/^(?:(?:www|[a-z]{2,3}(?:-[a-z]{2,4})?)\.)?wordpress\.org$/', strtolower($parts['host'] ?? '')) !== 1) {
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
