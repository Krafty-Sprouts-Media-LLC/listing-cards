<?php

/**
 * The Listing Cards plugin: its card, hooks, jobs and admin area.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards;

use KraftySprouts\ListingCards\Card\ListingCard;
use Teme\Contracts\Cards\HasCards;
use Teme\Contracts\Hooks\Hooks;
use Teme\Contracts\Plugins\Plugin;

/**
 * The plugin class Teme starts: it answers the Store listing card and
 * subscribes to the hooks that keep the listing library up to date.
 *
 * @since 0.1.0
 */
final class ListingCards implements HasCards, Plugin
{
    /**
     * Subscribes to the hooks the plugin listens for.
     *
     * @since 0.1.0
     */
    public function register(Hooks $hooks): void {}

    /**
     * The plugin's cards, by the ids its manifest declares.
     *
     * @return array{listing: ListingCard}
     *
     * @since 0.1.0
     */
    public function cards(): array
    {
        return ['listing' => new ListingCard()];
    }
}
