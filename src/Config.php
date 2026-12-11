<?php

/**
 * The plugin's settings, read with their defaults.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards;

use Teme\Contracts\Settings\SettingsReader;

/**
 * The plugin's settings, each with its default when unset or not valid:
 * the store country, the store language, and whether buttons open a new tab.
 *
 * @since 0.1.0
 */
final class Config
{
    public const string GROUP = 'plugin.listing-cards';

    public function __construct(private SettingsReader $settings) {}

    /**
     * The two-letter store country, lower case: `us` unless set.
     *
     * @since 0.1.0
     */
    public function country(): string
    {
        $country = strtolower(trim($this->settings->string(self::GROUP, 'country')));

        return preg_match('/^[a-z]{2}$/', $country) === 1 ? $country : 'us';
    }

    /**
     * The store language, such as `en`: `en` unless set.
     *
     * @since 0.1.0
     */
    public function language(): string
    {
        $language = trim($this->settings->string(self::GROUP, 'language'));

        return preg_match('/^[A-Za-z]{2}([-_][A-Za-z]{2})?$/', $language) === 1 ? $language : 'en';
    }

    /**
     * Whether a store link opens in a new tab: yes unless switched off.
     *
     * @since 0.1.0
     */
    public function newTab(): bool
    {
        return $this->settings->get(self::GROUP, 'new_tab') === null || $this->settings->bool(self::GROUP, 'new_tab');
    }
}
