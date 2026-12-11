<?php

/**
 * Finding a stored listing by the link a card holds.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Store;

use KraftySprouts\ListingCards\Sources\Parsed;

/**
 * Finds the stored listing a parsed link names, so the card draws from the
 * library without knowing how it is stored.
 *
 * @since 0.1.0
 */
interface FindsListing
{
    /**
     * The listing with that source, id and country, or null when the
     * library doesn't have it yet.
     *
     * @since 0.1.0
     */
    public function find(Parsed $parsed): ?Listing;
}
