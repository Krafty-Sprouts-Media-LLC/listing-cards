<?php

/**
 * The job that adds a published article's store links to the library.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Jobs;

use KraftySprouts\ListingCards\Body\CardLinks;
use KraftySprouts\ListingCards\Config;
use KraftySprouts\ListingCards\Sources\Sources;
use KraftySprouts\ListingCards\Store\Listings;
use KraftySprouts\ListingCards\Store\Uses;
use Teme\Contracts\Content\ItemBodyReader;
use Teme\Contracts\Content\ReadRefused;
use Teme\Contracts\Jobs\JobContext;
use Teme\Contracts\Jobs\JobHandler;
use Teme\Contracts\Jobs\Jobs;

/**
 * Reads a published article, adds each Store listing card's link to the
 * library, queues a fetch for each listing new to it, and records which
 * listings the article shows. An article it can't read is forgotten.
 *
 * @since 0.1.0
 */
final class SyncItem implements JobHandler
{
    public const string KEY = 'sync-item';

    public function __construct(
        private ItemBodyReader $bodies,
        private Sources $sources,
        private Config $config,
        private Listings $listings,
        private Uses $uses,
        private Jobs $jobs,
    ) {}

    public function handle(JobContext $context): void
    {
        $itemId = (string) ($context->payload()['item'] ?? '');

        if ($itemId === '') {
            return;
        }

        try {
            $document = $this->bodies->body($itemId)->document;
        } catch (ReadRefused) {
            $this->uses->removeFor($itemId);
            $context->summary(__('The article isn’t published, so it shows no listings.'));

            return;
        }

        $ids = [];
        $new = [];

        foreach (CardLinks::in($document) as $link) {
            $parsed = $this->sources->parse($link, $this->config->country());

            if ($parsed === null) {
                continue;
            }

            [$listing, $created] = $this->listings->findOrCreate($parsed);
            $ids[] = $listing->id;

            if ($created) {
                $new[] = $listing->id;
            }
        }

        // Uses first: a fetch that finishes at once must find this article to purge it.
        $this->uses->replaceFor($itemId, $ids);

        foreach ($new as $id) {
            $this->jobs->queue(FetchListing::KEY, ['listing' => $id]);
        }

        $context->summary(__('The article shows :count listings; :added are new.', ['count' => count(array_unique($ids)), 'added' => count($new)]));
    }
}
