<?php

/**
 * A settings reader for unit tests: the values given, nothing else.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Tests\Support;

use Teme\Contracts\Settings\SettingsReader;

/**
 * Answers settings from one array of the plugin's group; a key not given
 * reads as unset (null, '', 0, false or []).
 *
 * @since 0.1.0
 */
final class FakeSettings implements SettingsReader
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function __construct(private array $values = []) {}

    public function group(string $group): array
    {
        return $group === 'plugin.listing-cards' ? $this->values : [];
    }

    public function get(string $group, string $key): mixed
    {
        return $this->group($group)[$key] ?? null;
    }

    public function string(string $group, string $key): string
    {
        return (string) ($this->get($group, $key) ?? '');
    }

    public function int(string $group, string $key): int
    {
        return (int) ($this->get($group, $key) ?? 0);
    }

    public function bool(string $group, string $key): bool
    {
        return (bool) ($this->get($group, $key) ?? false);
    }

    public function stringList(string $group, string $key): array
    {
        return array_values(array_map('strval', (array) ($this->get($group, $key) ?? [])));
    }
}
