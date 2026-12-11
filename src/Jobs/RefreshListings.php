<?php

/**
 * The daily job that refreshes listings not checked in a day.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Jobs;

use DateTimeImmutable;
use KraftySprouts\ListingCards\Store\Listings;
use Teme\Contracts\Jobs\JobContext;
use Teme\Contracts\Jobs\JobHandler;
use Teme\Contracts\Jobs\Jobs;
use Teme\Contracts\Jobs\QueueOptions;

/**
 * Queues a fetch for each listing not checked in the last day, oldest first,
 * at most 200 a run, one a second so the stores aren't asked all at once.
 *
 * @since 0.1.0
 */
final class RefreshListings implements JobHandler
{
    public const string KEY = 'refresh-listings';

    /** The most listings one run queues. */
    public const int BATCH = 200;

    public function __construct(
        private Listings $listings,
        private Jobs $jobs,
    ) {}

    public function handle(JobContext $context): void
    {
        $stale = $this->listings->stale(self::BATCH, new DateTimeImmutable('-24 hours'));
        $total = count($stale);

        foreach ($stale as $index => $listing) {
            $this->jobs->queue(FetchListing::KEY, ['listing' => $listing->id], null, new QueueOptions(delaySeconds: $index, uniqueKey: 'fetch-'.$listing->id));
            $context->progress($index + 1, $total);
        }

        $context->summary(__('Queued :count listings to refresh.', ['count' => $total]));
    }
}
