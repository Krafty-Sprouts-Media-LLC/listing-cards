<?php

/**
 * The Store listing card editors place in an article.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Card;

use KraftySprouts\ListingCards\Config;
use KraftySprouts\ListingCards\Sources\Sources;
use KraftySprouts\ListingCards\Store\FindsListing;
use Teme\Contracts\Cards\CardInstance;
use Teme\Contracts\Cards\PluginCard;

// A library search (a "choice" field) belongs beside "link" once temecms/teme#1139 lets article cards offer choices.

/**
 * The Store listing card: reads the pasted link and draws the listing from
 * the data the plugin fetched earlier, never from the network.
 *
 * @since 0.1.0
 */
final class ListingCard implements PluginCard
{
    public function __construct(
        private FindsListing $listings,
        private Sources $sources,
        private Config $config,
    ) {}

    /**
     * The card's markup, or an empty string for a link no store reads.
     *
     * @since 0.1.0
     */
    public function render(CardInstance $card): string
    {
        $link = $card->values['link'] ?? null;
        $parsed = is_string($link) ? $this->sources->parse($link, $this->config->country()) : null;

        if ($parsed === null) {
            return '';
        }

        return CardMarkup::render($this->listings->find($parsed), $parsed, $card->values, $this->sources->get($parsed->source), $this->config);
    }
}
