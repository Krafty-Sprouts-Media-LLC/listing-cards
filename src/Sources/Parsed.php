<?php

/**
 * A pasted link, read as a listing in one store.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

/**
 * A pasted link, read: which store, the listing's id there, and the store
 * country (empty for a store whose data doesn't differ by country).
 *
 * @since 0.1.0
 */
final readonly class Parsed
{
    public function __construct(
        public string $source,
        public string $externalId,
        public string $country,
    ) {}
}
