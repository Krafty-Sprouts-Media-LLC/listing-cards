<?php

/**
 * Turning a store's text, dates and image addresses into what a card shows.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.2.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

/**
 * What every source does to a store's answer before it is stored: text made
 * plain, ratings, dates and image addresses checked, so the card never
 * draws markup a store sent.
 *
 * @since 0.2.0
 */
trait ReadsStoreText
{
    /** The most characters a listing's summary keeps. */
    public const int SUMMARY_LENGTH = 300;

    /** The most screenshots a listing keeps. */
    public const int SCREENSHOTS = 5;

    /**
     * Store text as plain text: entities decoded, scripts and styles dropped
     * with their content, tags removed, spaces collapsed. Null when empty.
     */
    protected static function plain(mixed $value, ?int $limit = null): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $text = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', ' ', $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        if ($limit !== null && mb_strlen($text) > $limit) {
            $text = rtrim(mb_substr($text, 0, $limit - 1)).'…';
        }

        return $text === '' ? null : $text;
    }

    /** The directory's 0–100 rating as 0–5 with one decimal, or null when nobody rated it. */
    protected static function rating(mixed $rating, mixed $count): ?float
    {
        return is_numeric($rating) && is_numeric($count) && (int) $count > 0 ? round(((float) $rating) / 20, 1) : null;
    }

    /** How many rated it, or null when nobody did. */
    protected static function ratingCount(mixed $count): ?int
    {
        return is_numeric($count) && (int) $count > 0 ? (int) $count : null;
    }

    /** The date part, Y-m-d, of the directory's `last_updated`, or null. */
    protected static function date(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^(\d{4}-\d{2}-\d{2})/', $value, $match) === 1 ? $match[1] : null;
    }

    /** An image address as https, or null when it isn't one. */
    protected static function image(mixed $url): ?string
    {
        if (! is_string($url) || $url === '') {
            return null;
        }

        $url = str_starts_with($url, '//') ? 'https:'.$url : $url;

        return str_starts_with($url, 'https://') ? $url : null;
    }
}
