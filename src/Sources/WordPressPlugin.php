<?php

/**
 * The wordpress.org plugin directory.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

/**
 * The wordpress.org plugin directory as a source of listings.
 *
 * @since 0.1.0
 */
final class WordPressPlugin extends WordPressOrg
{
    public function key(): string
    {
        return 'wordpress-plugin';
    }

    public function fetch(string $id, string $country): Fetched
    {
        $data = $this->ask('https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]='.rawurlencode($id)
            .'&request[fields][icons]=1&request[fields][short_description]=1&request[fields][active_installs]=1'
            .'&request[fields][screenshots]=1&request[fields][sections]=0');

        $icons = is_array($data['icons'] ?? null) ? $data['icons'] : [];
        $installs = is_numeric($data['active_installs'] ?? null) && (int) $data['active_installs'] > 0
            ? number_format((int) $data['active_installs']).'+'
            : null;

        return new Fetched(
            name: self::plain($data['name']) ?? $id,
            developer: self::plain($data['author'] ?? null),
            iconUrl: self::image($icons['2x'] ?? $icons['1x'] ?? $icons['svg'] ?? $icons['default'] ?? null),
            rating: self::rating($data['rating'] ?? null, $data['num_ratings'] ?? null),
            ratingCount: self::ratingCount($data['num_ratings'] ?? null),
            price: __('Free'),
            version: self::plain($data['version'] ?? null),
            updatedAt: self::date($data['last_updated'] ?? null),
            installs: $installs,
            summary: self::plain($data['short_description'] ?? null, self::SUMMARY_LENGTH),
            screenshots: $this->screenshots($data['screenshots'] ?? []),
        );
    }

    /**
     * Up to five screenshot addresses, in the directory's order.
     *
     * @return list<string>
     */
    private function screenshots(mixed $screenshots): array
    {
        $found = [];

        foreach (is_array($screenshots) ? $screenshots : [] as $shot) {
            $url = self::image(is_array($shot) ? ($shot['src'] ?? null) : null);

            if ($url !== null) {
                $found[] = $url;
            }
        }

        return array_slice($found, 0, self::SCREENSHOTS);
    }

    protected function directory(): string
    {
        return 'plugins';
    }
}
