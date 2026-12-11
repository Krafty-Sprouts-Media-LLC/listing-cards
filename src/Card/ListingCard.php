<?php

/**
 * The Store listing card editors place in an article.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Card;

use Teme\Contracts\Cards\CardInstance;
use Teme\Contracts\Cards\PluginCard;

// A library search (a "choice" field) belongs beside "link" once temecms/teme#1139 lets article cards offer choices.

/**
 * The Store listing card: draws a store listing from the data the plugin
 * fetched earlier, never from the network.
 *
 * @since 0.1.0
 */
final class ListingCard implements PluginCard
{
    /**
     * The card's markup, or an empty string to draw nothing.
     *
     * @since 0.1.0
     */
    public function render(CardInstance $card): string
    {
        return '';
    }
}
