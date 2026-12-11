<?php

/**
 * Pest bootstrap and the helpers every unit test shares.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

// Teme gives __() on a live site, and the plugin's words go through it.
// In the package's own unit tests it fills :placeholders and nothing more.
if (! function_exists('__')) {
    function __(string $key, array $replace = []): string
    {
        foreach ($replace as $name => $value) {
            $key = str_replace(':'.$name, (string) $value, $key);
        }

        return $key;
    }
}

/**
 * The plugin's manifest, decoded.
 *
 * @return array<string, mixed>
 */
function manifest(): array
{
    return json_decode((string) file_get_contents(__DIR__.'/../teme-plugin.json'), true, 512, JSON_THROW_ON_ERROR);
}
