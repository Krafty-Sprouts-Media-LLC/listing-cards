<?php

/**
 * The wordpress.org theme directory.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

/**
 * The wordpress.org theme directory as a source of listings.
 *
 * @since 0.1.0
 */
final class WordPressTheme extends WordPressOrg
{
    public function key(): string
    {
        return 'wordpress-theme';
    }

    public function fetch(string $id, string $country): Fetched
    {
        $data = $this->ask('https://api.wordpress.org/themes/info/1.2/?action=theme_information&request[slug]='.rawurlencode($id)
            .'&request[fields][screenshot_url]=1&request[fields][rating]=1&request[fields][num_ratings]=1&request[fields][sections]=1');

        $author = $data['author'] ?? null;
        $sections = is_array($data['sections'] ?? null) ? $data['sections'] : [];

        return new Fetched(
            name: self::plain($data['name']) ?? $id,
            developer: self::plain(is_array($author) ? ($author['display_name'] ?? $author['author'] ?? null) : $author),
            iconUrl: self::image($data['screenshot_url'] ?? null),
            rating: self::rating($data['rating'] ?? null, $data['num_ratings'] ?? null),
            ratingCount: self::ratingCount($data['num_ratings'] ?? null),
            price: __('Free'),
            version: self::plain($data['version'] ?? null),
            updatedAt: self::date($data['last_updated'] ?? null),
            summary: self::plain($sections['description'] ?? null, self::SUMMARY_LENGTH),
        );
    }

    protected function directory(): string
    {
        return 'themes';
    }
}
