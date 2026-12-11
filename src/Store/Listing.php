<?php

/**
 * One listing in the library, as stored.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Store;

use KraftySprouts\ListingCards\Sources\Fetched;

/**
 * One listing in the library: where it comes from, its last good details,
 * and how the last try to fetch it went (pending, ok, failed or gone).
 *
 * @since 0.1.0
 */
final readonly class Listing
{
    public const string PENDING = 'pending';

    public const string OK = 'ok';

    public const string FAILED = 'failed';

    public const string GONE = 'gone';

    public function __construct(
        public string $id,
        public string $source,
        public string $externalId,
        public string $country,
        public ?Fetched $data,
        public string $status,
        public ?string $error,
        public ?string $fetchedAt,
        public ?string $checkedAt,
    ) {}
}
