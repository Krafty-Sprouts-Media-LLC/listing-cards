<?php

/**
 * The listing library, kept in the plugin's own table.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Store;

use KraftySprouts\ListingCards\Sources\Parsed;
use LogicException;

/**
 * The listing library in `listing_cards_listings`: finds, adds and updates
 * listings and pages them for the admin.
 *
 * @since 0.1.0
 */
final class Listings implements FindsListing
{
    public function find(Parsed $parsed): ?Listing
    {
        throw new LogicException('The listing table arrives in the next task.');
    }
}
