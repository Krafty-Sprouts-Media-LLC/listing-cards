<?php

/**
 * A cards-changed door for tests: records each purge asked for.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Tests\Support;

use Teme\Contracts\Cards\CardsChanged;

/**
 * Records each notify() call's content ids (null for every page with the plugin's cards).
 *
 * @since 0.1.0
 */
final class SpyCardsChanged implements CardsChanged
{
    /** @var list<list<string>|null> */
    public array $calls = [];

    public function notify(?array $contentIds = null): void
    {
        $this->calls[] = $contentIds;
    }
}
