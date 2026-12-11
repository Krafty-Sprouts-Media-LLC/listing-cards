<?php

/**
 * Finding the Store listing cards' links in an article's document.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Body;

/**
 * Walks an article's Tiptap document and collects the links of this plugin's
 * Store listing cards: every `plugin-card` node whose card is
 * `listing-cards:listing`, at any depth, in document order.
 *
 * @since 0.1.0
 */
final class CardLinks
{
    /** The node type core stores every plugin card as. */
    public const string NODE = 'plugin-card';

    /** This plugin's card key, `{code}:{id}`. */
    public const string CARD = 'listing-cards:listing';

    /**
     * The trimmed, non-empty links, in document order, repeats kept.
     *
     * @param  array<string, mixed>  $document
     * @return list<string>
     *
     * @since 0.1.0
     */
    public static function in(array $document): array
    {
        $links = [];
        $stack = [$document];

        while ($stack !== []) {
            $node = array_pop($stack);

            if (! is_array($node)) {
                continue;
            }

            $attrs = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];

            if (($node['type'] ?? null) === self::NODE && ($attrs['card'] ?? null) === self::CARD) {
                $link = is_array($attrs['values'] ?? null) ? ($attrs['values']['link'] ?? null) : null;

                if (is_string($link) && trim($link) !== '') {
                    $links[] = trim($link);
                }
            }

            $children = is_array($node['content'] ?? null) ? $node['content'] : [];

            foreach (array_reverse($children) as $child) {
                $stack[] = $child;
            }
        }

        return $links;
    }
}
