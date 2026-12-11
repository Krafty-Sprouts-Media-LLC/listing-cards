<?php

/**
 * The Store listing card's markup.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Card;

use KraftySprouts\ListingCards\Config;
use KraftySprouts\ListingCards\Sources\Fetched;
use KraftySprouts\ListingCards\Sources\Parsed;
use KraftySprouts\ListingCards\Sources\Source;
use KraftySprouts\ListingCards\Store\Listing;

/**
 * Builds the Store listing card's markup from a stored listing: plain,
 * escaped, with nothing about the visitor. Without data it draws a plain
 * store link instead.
 *
 * @since 0.1.0
 */
final class CardMarkup
{
    /** The most screenshots the full style shows. */
    private const int SHOTS = 3;

    /**
     * The card for a listing, or a plain store link when there is no data yet.
     *
     * @param  array<string, mixed>  $values
     *
     * @since 0.1.0
     */
    public static function render(?Listing $listing, Parsed $parsed, array $values, Source $source, Config $config): string
    {
        $url = $source->storeUrl($parsed->externalId, $parsed->country);
        $data = $listing?->data;

        if ($listing === null || $data === null || $listing->status === Listing::PENDING) {
            $name = $data?->name ?? $parsed->externalId;

            return '<a class="lc-fallback" href="'.self::e($url).'"'.self::linkAttributes($config).'>'
                .self::e(__('View :name on :store', ['name' => $name, 'store' => $source->label()])).'</a>';
        }

        $style = ($values['style'] ?? null) === 'full' ? 'full' : 'compact';
        $label = is_string($values['button'] ?? null) && trim($values['button']) !== '' ? trim($values['button']) : $source->buttonLabel();

        $html = '<article class="lc-card lc-'.$style.' lc-'.self::e($parsed->source).'">';

        if ($data->iconUrl !== null) {
            $html .= '<img class="lc-icon" src="'.self::e($data->iconUrl).'" width="64" height="64" loading="lazy" alt="">';
        }

        $html .= '<div class="lc-body"><h3 class="lc-name">'.self::e($data->name).'</h3>';

        if ($data->developer !== null) {
            $html .= '<p class="lc-developer">'.self::e($data->developer).'</p>';
        }

        $html .= self::meta($data).'</div>';

        $html .= $listing->status === Listing::GONE
            ? '<span class="lc-gone">'.self::e(__('No longer available on :store', ['store' => $source->label()])).'</span>'
            : '<a class="lc-button" href="'.self::e($url).'"'.self::linkAttributes($config).'>'.self::e($label).'</a>';

        if ($style === 'full') {
            $html .= self::full($data);
        }

        return $html.'</article>';
    }

    /** The rating, price, installs and category line. */
    private static function meta(Fetched $data): string
    {
        $parts = [];

        if ($data->rating !== null) {
            $stars = (int) round($data->rating);
            $count = $data->ratingCount !== null ? number_format($data->ratingCount) : null;
            $spoken = $count !== null
                ? __('Rated :rating out of 5 from :count ratings', ['rating' => self::number($data->rating), 'count' => $count])
                : __('Rated :rating out of 5', ['rating' => self::number($data->rating)]);

            $parts[] = '<span class="lc-rating" aria-label="'.self::e($spoken).'">'
                .'<span class="lc-stars" aria-hidden="true">'.str_repeat('★', $stars).str_repeat('☆', 5 - $stars).'</span> '
                .'<span aria-hidden="true">'.self::e(self::number($data->rating)).($count !== null ? ' ('.self::e($count).')' : '').'</span></span>';
        }

        foreach ([$data->price, $data->installs !== null ? __(':count installs', ['count' => $data->installs]) : null, $data->category] as $part) {
            if ($part !== null) {
                $parts[] = '<span>'.self::e($part).'</span>';
            }
        }

        return $parts === [] ? '' : '<p class="lc-meta">'.implode(' ', $parts).'</p>';
    }

    /** The full style's summary and screenshots. */
    private static function full(Fetched $data): string
    {
        $html = $data->summary !== null ? '<p class="lc-summary">'.self::e($data->summary).'</p>' : '';
        $shots = array_slice($data->screenshots, 0, self::SHOTS);

        if ($shots !== []) {
            $html .= '<div class="lc-shots">';

            foreach ($shots as $shot) {
                $html .= '<img class="lc-shot" src="'.self::e($shot).'" loading="lazy" alt="">';
            }

            $html .= '</div>';
        }

        return $html;
    }

    private static function linkAttributes(Config $config): string
    {
        return ' rel="nofollow noopener"'.($config->newTab() ? ' target="_blank"' : '');
    }

    private static function number(float $rating): string
    {
        return number_format($rating, 1);
    }

    private static function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
