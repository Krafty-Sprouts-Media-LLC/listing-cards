<?php

/**
 * What every store a listing can come from does.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

/**
 * One store a listing can come from: it reads that store's links without the
 * network, builds its addresses, and fetches a listing's details in a job.
 *
 * @since 0.1.0
 */
interface Source
{
    /** The source's key, stored with each listing, such as `wordpress-plugin`. */
    public function key(): string;

    /** The store's name people read, such as `WordPress.org`. */
    public function label(): string;

    /** The store button's default label, such as `View on WordPress.org`. */
    public function buttonLabel(): string;

    /** Whether the store's data differs by country, so a listing keeps one. */
    public function usesCountry(): bool;

    /**
     * The listing's id in the store, read from a pasted link, or null when
     * the link isn't one of this store's listing pages. Never uses the network.
     */
    public function parse(string $link): ?string;

    /** The listing's page in the store, built from its id alone. */
    public function storeUrl(string $id, string $country): string;

    /**
     * The listing's details, from the store. Only ever called from a job.
     *
     * @throws Gone when the store no longer has the listing
     * @throws FetchFailed when the store couldn't be read this time
     */
    public function fetch(string $id, string $country): Fetched;
}
