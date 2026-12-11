<?php

/**
 * A listing's details, the same shape for every store.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

/**
 * A listing's details as fetched, the same shape for every store. A detail a
 * store doesn't have is null; text is plain, never markup.
 *
 * @since 0.1.0
 */
final readonly class Fetched
{
    /**
     * @param  list<string>  $screenshots
     */
    public function __construct(
        public string $name,
        public ?string $developer = null,
        public ?string $iconUrl = null,
        public ?float $rating = null,
        public ?int $ratingCount = null,
        public ?string $price = null,
        public ?string $category = null,
        public ?string $version = null,
        public ?string $updatedAt = null,
        public ?string $installs = null,
        public ?string $summary = null,
        public array $screenshots = [],
    ) {}

    /**
     * The details as stored in the listing's JSON column.
     *
     * @return array<string, mixed>
     *
     * @since 0.1.0
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * Details read back from the JSON column; unknown keys are ignored.
     *
     * @param  array<string, mixed>  $data
     *
     * @since 0.1.0
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) ($data['name'] ?? ''),
            developer: self::text($data['developer'] ?? null),
            iconUrl: self::text($data['iconUrl'] ?? null),
            rating: isset($data['rating']) ? (float) $data['rating'] : null,
            ratingCount: isset($data['ratingCount']) ? (int) $data['ratingCount'] : null,
            price: self::text($data['price'] ?? null),
            category: self::text($data['category'] ?? null),
            version: self::text($data['version'] ?? null),
            updatedAt: self::text($data['updatedAt'] ?? null),
            installs: self::text($data['installs'] ?? null),
            summary: self::text($data['summary'] ?? null),
            screenshots: array_values(array_filter((array) ($data['screenshots'] ?? []), 'is_string')),
        );
    }

    private static function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
