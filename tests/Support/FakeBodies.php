<?php

/**
 * A published-body reader for tests: documents given by item id.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Tests\Support;

use Teme\Contracts\Content\ItemBody;
use Teme\Contracts\Content\ItemBodyReader;
use Teme\Contracts\Content\ItemRef;
use Teme\Contracts\Content\ReadRefused;

/**
 * Answers the published body of the items given; any other item is refused,
 * as the real reader refuses an item that isn't published.
 *
 * @since 0.1.0
 */
final class FakeBodies implements ItemBodyReader
{
    /** @var array<string, array<string, mixed>> */
    public array $documents = [];

    public function body(string $itemId): ItemBody
    {
        if (! isset($this->documents[$itemId])) {
            throw new ReadRefused('Not a published public item.');
        }

        return new ItemBody(new ItemRef($itemId, 'post', 'A post', 'published', null, 'en'), 'rev1', $this->documents[$itemId], []);
    }

    /**
     * A document holding a Store listing card for each link.
     *
     * @param  list<string>  $links
     * @return array<string, mixed>
     */
    public static function withCards(array $links): array
    {
        return ['type' => 'doc', 'content' => array_map(
            fn (string $link): array => ['type' => 'plugin-card', 'attrs' => ['id' => 'n'.crc32($link), 'card' => 'listing-cards:listing', 'values' => ['link' => $link]]],
            $links,
        )];
    }
}
