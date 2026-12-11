<?php

/**
 * An in-memory listing library for unit tests of the card.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Tests\Support;

use KraftySprouts\ListingCards\Sources\Parsed;
use KraftySprouts\ListingCards\Store\FindsListing;
use KraftySprouts\ListingCards\Store\Listing;

/**
 * Finds listings from a list held in memory, by source, id and country.
 *
 * @since 0.1.0
 */
final class MemoryListings implements FindsListing
{
    /** @var list<Listing> */
    private array $listings;

    public function __construct(Listing ...$listings)
    {
        $this->listings = array_values($listings);
    }

    public function find(Parsed $parsed): ?Listing
    {
        foreach ($this->listings as $listing) {
            if ($listing->source === $parsed->source && $listing->externalId === $parsed->externalId && $listing->country === $parsed->country) {
                return $listing;
            }
        }

        return null;
    }
}
