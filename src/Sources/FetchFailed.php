<?php

/**
 * Thrown when a store couldn't be read this time.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

use RuntimeException;

/**
 * Thrown by a source when the store couldn't be read or answered something
 * it can't use, so the listing keeps its earlier data and is tried again.
 *
 * @since 0.1.0
 */
final class FetchFailed extends RuntimeException {}
