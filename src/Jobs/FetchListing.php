<?php

/**
 * The job that fetches one listing from its store.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Jobs;

/**
 * Fetches one listing's details from its store and records the outcome.
 *
 * @since 0.1.0
 */
final class FetchListing
{
    public const string KEY = 'fetch-listing';
}
