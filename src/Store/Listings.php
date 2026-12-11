<?php

/**
 * The listing library, kept in the plugin's own table.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Store;

use DateTimeImmutable;
use KraftySprouts\ListingCards\Sources\Fetched;
use KraftySprouts\ListingCards\Sources\Parsed;
use stdClass;

/**
 * The listing library in `listing_cards_listings`: finds, adds and updates
 * listings, and lists the ones due for a refresh.
 *
 * @since 0.1.0
 */
final class Listings implements FindsListing
{
    /**
     * The listing a parsed link names, or null when the library hasn't got it.
     *
     * @since 0.1.0
     */
    public function find(Parsed $parsed): ?Listing
    {
        $row = Db::table(Db::LISTINGS)
            ->where('source', $parsed->source)
            ->where('external_id', $parsed->externalId)
            ->where('country', $parsed->country)
            ->first();

        return $row === null ? null : self::listing($row);
    }

    /**
     * The listing with this id, or null.
     *
     * @since 0.1.0
     */
    public function byId(string $id): ?Listing
    {
        $row = Db::table(Db::LISTINGS)->where('id', $id)->first();

        return $row === null ? null : self::listing($row);
    }

    /**
     * The listing a parsed link names, added as pending when the library
     * hasn't got it; the second value says whether it was added now.
     *
     * @return array{0: Listing, 1: bool}
     *
     * @since 0.1.0
     */
    public function findOrCreate(Parsed $parsed): array
    {
        $found = $this->find($parsed);

        if ($found !== null) {
            return [$found, false];
        }

        return $this->add($parsed);
    }

    /**
     * Adds the listing as pending, or answers the one another process added
     * first; the second value says whether it was added now.
     *
     * @return array{0: Listing, 1: bool}
     *
     * @since 0.1.0
     */
    public function add(Parsed $parsed): array
    {
        // ON CONFLICT DO NOTHING: a listing another process added first is no
        // error, so a surrounding transaction (the admin's save) stays usable.
        $added = Db::table(Db::LISTINGS)->insertOrIgnore([
            'id' => Db::newId(),
            'source' => $parsed->source,
            'external_id' => $parsed->externalId,
            'country' => $parsed->country,
            'status' => Listing::PENDING,
            'created_at' => Db::now(),
        ]);

        return [$this->find($parsed) ?? throw new \LogicException('A listing vanished as it was added.'), $added === 1];
    }

    /**
     * Stores fresh details: the listing is ok, and its last error is cleared.
     *
     * @since 0.1.0
     */
    public function recordFetched(string $id, Fetched $data): void
    {
        $now = Db::now();

        Db::table(Db::LISTINGS)->where('id', $id)->update([
            'data' => json_encode($data->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'status' => Listing::OK,
            'error' => null,
            'fetched_at' => $now,
            'checked_at' => $now,
        ]);
    }

    /**
     * Records a failed fetch: earlier details stay, and a listing that never
     * had any stays pending.
     *
     * @since 0.1.0
     */
    public function recordFailed(string $id, string $error): void
    {
        $hasData = Db::table(Db::LISTINGS)->where('id', $id)->whereNotNull('data')->exists();

        Db::table(Db::LISTINGS)->where('id', $id)->update([
            'status' => $hasData ? Listing::FAILED : Listing::PENDING,
            'error' => mb_substr($error, 0, 500),
            'checked_at' => Db::now(),
        ]);
    }

    /**
     * Records that the store no longer has the listing; its details stay.
     *
     * @since 0.1.0
     */
    public function recordGone(string $id): void
    {
        Db::table(Db::LISTINGS)->where('id', $id)->update([
            'status' => Listing::GONE,
            'error' => null,
            'checked_at' => Db::now(),
        ]);
    }

    /**
     * Up to $limit listings last checked before $before, never-checked first,
     * then oldest first.
     *
     * @return list<Listing>
     *
     * @since 0.1.0
     */
    public function stale(int $limit, DateTimeImmutable $before): array
    {
        return Db::table(Db::LISTINGS)
            ->where(fn ($query) => $query->whereNull('checked_at')->orWhere('checked_at', '<', $before->format('Y-m-d H:i:sP')))
            ->orderByRaw('checked_at asc nulls first')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (stdClass $row): Listing => self::listing($row))
            ->values()
            ->all();
    }

    /**
     * Deletes a listing; its uses go with it.
     *
     * @since 0.1.0
     */
    public function delete(string $id): void
    {
        Db::table(Db::LISTINGS)->where('id', $id)->delete();
    }

    /**
     * One page of listings for the admin table: searched by name or id, sorted
     * by rating or last fetch (newest first otherwise), with the total.
     *
     * @return array{0: list<Listing>, 1: int}
     *
     * @since 0.1.0
     */
    public function page(string $search, ?string $sort, string $direction, int $page, int $perPage): array
    {
        $query = Db::table(Db::LISTINGS);
        $search = trim($search);

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(fn ($where) => $where->where('external_id', 'ilike', $like)->orWhereRaw("data->>'name' ilike ?", [$like]));
        }

        $total = (clone $query)->count();
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        match ($sort) {
            'rating' => $query->orderByRaw("(data->>'rating')::numeric {$direction} nulls last"),
            'fetched' => $query->orderByRaw("fetched_at {$direction} nulls last"),
            default => $query->orderBy('created_at', 'desc'),
        };

        $perPage = max(1, min(100, $perPage));
        $rows = $query->orderBy('id')->offset((max(1, $page) - 1) * $perPage)->limit($perPage)->get();

        return [$rows->map(fn (stdClass $row): Listing => self::listing($row))->values()->all(), $total];
    }

    private static function listing(stdClass $row): Listing
    {
        $data = is_string($row->data) ? json_decode($row->data, true) : null;

        return new Listing(
            id: (string) $row->id,
            source: (string) $row->source,
            externalId: (string) $row->external_id,
            country: (string) $row->country,
            data: is_array($data) ? Fetched::fromArray($data) : null,
            status: (string) $row->status,
            error: is_string($row->error) ? $row->error : null,
            fetchedAt: is_string($row->fetched_at) ? $row->fetched_at : null,
            checkedAt: is_string($row->checked_at) ? $row->checked_at : null,
        );
    }
}
