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
        throw new FetchFailed('not built');
    }

    protected function directory(): string
    {
        return 'plugins';
    }
}
