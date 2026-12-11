<?php

/**
 * Every source the plugin knows, and reading a link against them.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Sources;

use InvalidArgumentException;

/**
 * Every source the plugin knows. Reads a pasted link against each in turn,
 * and finds a source by its key.
 *
 * @since 0.1.0
 */
final class Sources
{
    /** @var array<string, Source> */
    private array $sources = [];

    public function __construct(Source ...$sources)
    {
        foreach ($sources as $source) {
            $this->sources[$source->key()] = $source;
        }
    }

    /**
     * The listing a pasted link names, or null when no source reads it. The
     * country is the site's store country for a source whose data differs
     * by country, and empty otherwise.
     *
     * @since 0.1.0
     */
    public function parse(string $link, string $siteCountry): ?Parsed
    {
        foreach ($this->sources as $source) {
            $id = $source->parse($link);

            if ($id !== null) {
                return new Parsed($source->key(), $id, $source->usesCountry() ? strtolower($siteCountry) : '');
            }
        }

        return null;
    }

    /**
     * The source with this key.
     *
     * @throws InvalidArgumentException when no source has it
     *
     * @since 0.1.0
     */
    public function get(string $key): Source
    {
        return $this->sources[$key] ?? throw new InvalidArgumentException('No source '.$key);
    }

    /**
     * Whether a source has this key.
     *
     * @since 0.1.0
     */
    public function has(string $key): bool
    {
        return isset($this->sources[$key]);
    }

    /**
     * Every source, in the order given.
     *
     * @return list<Source>
     *
     * @since 0.1.0
     */
    public function all(): array
    {
        return array_values($this->sources);
    }
}
