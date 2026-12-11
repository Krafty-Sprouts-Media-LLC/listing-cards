<?php

/**
 * Thrown when a store no longer has a listing.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

use RuntimeException;

/**
 * Thrown by a source when the store says the listing doesn't exist any more.
 *
 * @since 0.1.0
 */
final class Gone extends RuntimeException {}
