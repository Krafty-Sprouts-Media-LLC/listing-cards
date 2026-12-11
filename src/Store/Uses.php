<?php

/**
 * Which published articles show which listing.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Store;

/**
 * Which published articles show which listing, in `listing_cards_uses`: one
 * row per listing and item. Used for "Used in" counts and to purge the right
 * pages when a listing changes.
 *
 * @since 0.1.0
 */
final class Uses
{
    /**
     * Makes these listings the item's uses, in place of any it had; repeats count once.
     *
     * @param  list<string>  $listingIds
     *
     * @since 0.1.0
     */
    public function replaceFor(string $itemId, array $listingIds): void
    {
        Db::transaction(function () use ($itemId, $listingIds): void {
            Db::table(Db::USES)->where('item_id', $itemId)->delete();

            $rows = array_map(fn (string $id): array => ['listing_id' => $id, 'item_id' => $itemId], array_values(array_unique($listingIds)));

            if ($rows !== []) {
                Db::table(Db::USES)->insert($rows);
            }
        });
    }

    /**
     * Removes every use of the item.
     *
     * @since 0.1.0
     */
    public function removeFor(string $itemId): void
    {
        Db::table(Db::USES)->where('item_id', $itemId)->delete();
    }

    /**
     * The ids of the items that show the listing.
     *
     * @return list<string>
     *
     * @since 0.1.0
     */
    public function itemsFor(string $listingId): array
    {
        return Db::table(Db::USES)->where('listing_id', $listingId)->orderBy('item_id')->pluck('item_id')->map(fn (mixed $id): string => (string) $id)->values()->all();
    }

    /**
     * How many items show the listing.
     *
     * @since 0.1.0
     */
    public function countFor(string $listingId): int
    {
        return Db::table(Db::USES)->where('listing_id', $listingId)->count();
    }
}
