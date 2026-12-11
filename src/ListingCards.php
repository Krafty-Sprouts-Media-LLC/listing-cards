<?php

/**
 * The Listing Cards plugin: its card, hooks, jobs and admin area.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards;

use KraftySprouts\ListingCards\Admin\ListingsArea;
use KraftySprouts\ListingCards\Card\ListingCard;
use KraftySprouts\ListingCards\Jobs\FetchListing;
use KraftySprouts\ListingCards\Jobs\RefreshListings;
use KraftySprouts\ListingCards\Jobs\SyncItem;
use KraftySprouts\ListingCards\Sources\AppStore;
use KraftySprouts\ListingCards\Sources\Sources;
use KraftySprouts\ListingCards\Sources\WordPressPlugin;
use KraftySprouts\ListingCards\Sources\WordPressTheme;
use KraftySprouts\ListingCards\Store\Listings;
use KraftySprouts\ListingCards\Store\Uses;
use Teme\Contracts\Admin\HasPluginArea;
use Teme\Contracts\Admin\PluginArea;
use Teme\Contracts\Cards\CardsChanged;
use Teme\Contracts\Cards\HasCards;
use Teme\Contracts\Content\ContentDeleted;
use Teme\Contracts\Content\ContentPublished;
use Teme\Contracts\Content\ContentRestored;
use Teme\Contracts\Content\ContentTrashed;
use Teme\Contracts\Content\ContentUnpublished;
use Teme\Contracts\Content\ItemBodyReader;
use Teme\Contracts\Hooks\Hooks;
use Teme\Contracts\Http\OutboundHttp;
use Teme\Contracts\Jobs\Jobs;
use Teme\Contracts\Jobs\PluginHasJobs;
use Teme\Contracts\Jobs\QueueOptions;
use Teme\Contracts\Plugins\Plugin;
use Teme\Contracts\Settings\SettingsReader;

/**
 * The plugin class Teme starts: it answers the Store listing card and
 * subscribes to the hooks that keep the listing library up to date.
 *
 * @since 0.1.0
 */
final class ListingCards implements HasCards, HasPluginArea, Plugin, PluginHasJobs
{
    /**
     * Teme hands the plugin only its own doors, so the plugin builds its
     * sources, settings and library from them.
     */
    public function __construct(
        private readonly SettingsReader $settings,
        private readonly OutboundHttp $http,
        private readonly Jobs $jobs,
        private readonly ItemBodyReader $bodies,
        private readonly CardsChanged $changed,
    ) {}

    /**
     * Subscribes to the hooks the plugin listens for.
     *
     * @since 0.1.0
     */
    public function register(Hooks $hooks): void
    {
        $hooks->on(ContentPublished::class, fn (ContentPublished $event) => $this->queueSync($event->item->id));
        // Restoring from the trash brings a published article back without ContentPublished.
        $hooks->on(ContentRestored::class, fn (ContentRestored $event) => $this->queueSync($event->item->id));
        $hooks->on(ContentUnpublished::class, static fn (ContentUnpublished $event) => new Uses()->removeFor($event->item->id));
        $hooks->on(ContentTrashed::class, static fn (ContentTrashed $event) => new Uses()->removeFor($event->item->id));
        $hooks->on(ContentDeleted::class, static fn (ContentDeleted $event) => new Uses()->removeFor($event->id));
    }

    /**
     * Queues a sync of the article's listings, once while one waits.
     *
     * @since 0.1.0
     */
    private function queueSync(string $itemId): void
    {
        $this->jobs->queue(SyncItem::KEY, ['item' => $itemId], null, new QueueOptions(uniqueKey: 'sync-'.$itemId));
    }

    /**
     * The plugin's job handlers, by the keys its manifest declares.
     *
     * @return array<string, \Teme\Contracts\Jobs\JobHandler>
     *
     * @since 0.1.0
     */
    public function jobs(): array
    {
        return [
            SyncItem::KEY => new SyncItem($this->bodies, $this->sources(), new Config($this->settings), new Listings(), new Uses(), $this->jobs),
            FetchListing::KEY => new FetchListing($this->sources(), new Listings(), new Uses(), $this->changed),
            RefreshListings::KEY => new RefreshListings(new Listings(), $this->jobs),
        ];
    }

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
     * The Store listings admin area.
     *
     * @since 0.1.0
     */
    public function pluginArea(): PluginArea
    {
        return new ListingsArea(new Listings(), new Uses(), $this->sources(), new Config($this->settings), $this->jobs);
    }

    /**
     * Every store the plugin reads listings from.
     *
     * @since 0.1.0
     */
    public function sources(): Sources
    {
        return new Sources(new WordPressPlugin($this->http), new WordPressTheme($this->http), new AppStore($this->http));
    }
}
