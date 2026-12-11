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
use KraftySprouts\ListingCards\Sources\Sources;
use KraftySprouts\ListingCards\Sources\WordPressPlugin;
use KraftySprouts\ListingCards\Sources\WordPressTheme;
use KraftySprouts\ListingCards\Store\Listings;
use Teme\Contracts\Cards\HasCards;
use Teme\Contracts\Hooks\Hooks;
use Teme\Contracts\Http\OutboundHttp;
use Teme\Contracts\Plugins\Plugin;
use Teme\Contracts\Settings\SettingsReader;

/**
 * The plugin class Teme starts: it answers the Store listing card and
 * subscribes to the hooks that keep the listing library up to date.
 *
 * @since 0.1.0
 */
final class ListingCards implements HasCards, Plugin
{
    /**
     * Teme hands the plugin only its own doors, so the plugin builds its
     * sources, settings and library from them.
     */
    public function __construct(
        private readonly SettingsReader $settings,
        private readonly OutboundHttp $http,
    ) {}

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
        return ['listing' => new ListingCard(new Listings(), $this->sources(), new Config($this->settings))];
    }

    /**
     * Every store the plugin reads listings from.
     *
     * @since 0.1.0
     */
    public function sources(): Sources
    {
        return new Sources(new WordPressPlugin($this->http), new WordPressTheme($this->http));
    }
}
