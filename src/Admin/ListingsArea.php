<?php

/**
 * The Store listings admin area.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Admin;

use DateTimeImmutable;
use DateTimeZone;
use KraftySprouts\ListingCards\Config;
use KraftySprouts\ListingCards\Jobs\FetchListing;
use KraftySprouts\ListingCards\Sources\Sources;
use KraftySprouts\ListingCards\Store\Listing;
use KraftySprouts\ListingCards\Store\Listings;
use KraftySprouts\ListingCards\Store\Uses;
use Teme\Contracts\Admin\AreaContext;
use Teme\Contracts\Admin\Chart;
use Teme\Contracts\Admin\HasRowById;
use Teme\Contracts\Admin\PluginArea;
use Teme\Contracts\Admin\Row;
use Teme\Contracts\Admin\RowPage;
use Teme\Contracts\Admin\Saved;
use Teme\Contracts\Admin\TableQuery;
use Teme\Contracts\Content\WriteRefused;
use Teme\Contracts\Jobs\Jobs;
use Teme\Contracts\Lists\Cell;

/**
 * The Store listings area: every listing in the library with its status and
 * where it's used, a form to add one by its store link, and delete for a
 * listing no article shows.
 *
 * @since 0.1.0
 */
final class ListingsArea implements HasRowById, PluginArea
{
    public const string RECORD = 'listings';

    public function __construct(
        private Listings $listings,
        private Uses $uses,
        private Sources $sources,
        private Config $config,
        private Jobs $jobs,
    ) {}

    public function figures(string $page, string $block, AreaContext $context): array
    {
        return [];
    }

    public function chart(string $page, string $block, AreaContext $context): Chart
    {
        return new Chart([], []);
    }

    /**
     * One page of the library's listings as table rows.
     *
     * @since 0.1.0
     */
    public function rows(string $record, TableQuery $query, AreaContext $context): RowPage
    {
        [$listings, $total] = $this->listings->page($query->search, $query->sort, $query->direction, $query->page, $query->perPage);

        return new RowPage(array_map(fn (Listing $listing): Row => $this->rowFor($listing, $context), $listings), $total);
    }

    /**
     * One listing as a table row, or null when there is no such listing.
     *
     * @since 0.1.0
     */
    public function row(string $record, string $id, AreaContext $context): ?Row
    {
        $listing = $this->listings->byId($id);

        return $listing === null ? null : $this->rowFor($listing, $context);
    }

    /**
     * A listing's form values: its store link.
     *
     * @return array{link: string}|null
     *
     * @since 0.1.0
     */
    public function values(string $record, string $id, AreaContext $context): ?array
    {
        $listing = $this->listings->byId($id);

        if ($listing === null || ! $this->sources->has($listing->source)) {
            return null;
        }

        return ['link' => $this->sources->get($listing->source)->storeUrl($listing->externalId, $listing->country)];
    }

    /**
     * Adds a listing by its store link and queues its fetch; an existing
     * listing is answered unchanged. A listing's link can't be changed.
     *
     * @since 0.1.0
     */
    public function save(string $record, ?string $id, array $values, AreaContext $context): Saved
    {
        $link = is_string($values['link'] ?? null) ? $values['link'] : '';
        $parsed = $this->sources->parse($link, $this->config->country());

        if ($parsed === null) {
            throw new WriteRefused(__('This isn’t a store link Listing Cards knows. Paste a wordpress.org plugin or theme, or an App Store app, address.'));
        }

        if ($id !== null) {
            $listing = $this->listings->byId($id);

            if ($listing === null || $listing->source !== $parsed->source || $listing->externalId !== $parsed->externalId || $listing->country !== $parsed->country) {
                throw new WriteRefused(__('Add the new link as its own listing.'));
            }

            return new Saved($listing->id, false);
        }

        [$listing, $created] = $this->listings->findOrCreate($parsed);

        if ($created) {
            $this->jobs->queue(FetchListing::KEY, ['listing' => $listing->id]);
        }

        return new Saved($listing->id, $created);
    }

    /**
     * Deletes the listings no article shows; a used listing is kept.
     *
     * @since 0.1.0
     */
    public function act(string $record, string $action, array $ids, AreaContext $context): Saved
    {
        if ($action !== 'delete') {
            throw new WriteRefused(__('Listings can only be deleted here.'));
        }

        $deleted = 0;

        foreach ($ids as $id) {
            if ($this->uses->countFor((string) $id) === 0) {
                $this->listings->delete((string) $id);
                $deleted++;
            }
        }

        if ($deleted === 0 && $ids !== []) {
            throw new WriteRefused(__('An article still shows this listing. Remove its card first.'));
        }

        return new Saved((string) ($ids[0] ?? ''), $deleted > 0);
    }

    private function rowFor(Listing $listing, AreaContext $context): Row
    {
        $source = $this->sources->has($listing->source) ? $this->sources->get($listing->source) : null;
        $used = $this->uses->countFor($listing->id);
        $name = $listing->data?->name ?? $listing->externalId;

        return new Row($listing->id, [
            'name' => $source === null ? Cell::text($name) : Cell::link($name, $source->storeUrl($listing->externalId, $listing->country)),
            'source' => Cell::text(self::sourceLabel($listing->source)),
            'rating' => $listing->data?->rating !== null ? Cell::number($listing->data->rating) : Cell::text('—'),
            'status' => self::status($listing->status),
            'fetched' => Cell::text(self::when($listing->fetchedAt, $context->timezone).($listing->error !== null ? ' · '.$listing->error : '')),
            'used' => Cell::number($used),
        ], $used > 0 ? ['delete'] : []);
    }

    private static function sourceLabel(string $source): string
    {
        return match ($source) {
            'wordpress-plugin' => __('WordPress.org plugin'),
            'wordpress-theme' => __('WordPress.org theme'),
            'app-store' => __('App Store'),
            default => $source,
        };
    }

    private static function status(string $status): Cell
    {
        return match ($status) {
            Listing::OK => Cell::badge(__('OK'), 'ok'),
            Listing::FAILED => Cell::badge(__('Failed'), 'warn'),
            Listing::GONE => Cell::badge(__('Gone'), 'danger'),
            default => Cell::badge(__('Waiting'), 'neutral'),
        };
    }

    private static function when(?string $at, string $timezone): string
    {
        if ($at === null) {
            return __('Never');
        }

        try {
            return new DateTimeImmutable($at)->setTimezone(new DateTimeZone($timezone))->format('Y-m-d H:i');
        } catch (\Exception) {
            return $at;
        }
    }
}
