<?php

/**
 * The one place Listing Cards touches Laravel's database layer.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Store;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB as Laravel;
use Illuminate\Support\Str;

/**
 * The one place Listing Cards touches Laravel's database layer. Nothing in
 * teme/contracts covers a plugin's own tables, and the handbook allows the
 * query builder on them, and only on them, kept in one class. Listing Cards
 * never queries a table of Teme's.
 *
 * @since 0.1.0
 */
final class Db
{
    public const string LISTINGS = 'listing_cards_listings';

    public const string USES = 'listing_cards_uses';

    /**
     * A query on one of Listing Cards' own tables.
     *
     * @since 0.1.0
     */
    public static function table(string $name): Builder
    {
        return Laravel::table($name);
    }

    /**
     * Runs the work in one transaction on the plugin's own tables.
     *
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     *
     * @since 0.1.0
     */
    public static function transaction(callable $work): mixed
    {
        return Laravel::transaction($work);
    }

    /**
     * A new row id: a lower-case ULID, sortable by when it was made.
     *
     * @since 0.1.0
     */
    public static function newId(): string
    {
        return strtolower((string) Str::ulid());
    }

    /**
     * Now, as the database stores timestamps.
     *
     * @since 0.1.0
     */
    public static function now(): string
    {
        return new \DateTimeImmutable()->format('Y-m-d H:i:sP');
    }
}
