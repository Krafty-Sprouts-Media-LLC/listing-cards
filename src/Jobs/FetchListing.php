<?php

/**
 * The job that fetches one listing from its store.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Jobs;

use KraftySprouts\ListingCards\Sources\FetchFailed;
use KraftySprouts\ListingCards\Sources\Gone;
use KraftySprouts\ListingCards\Sources\Sources;
use KraftySprouts\ListingCards\Store\Listings;
use KraftySprouts\ListingCards\Store\Uses;
use Teme\Contracts\Cards\CardsChanged;
use Teme\Contracts\Jobs\JobContext;
use Teme\Contracts\Jobs\JobHandler;

/**
 * Fetches one listing from its store and records the outcome: fresh details,
 * gone from the store, or a failure that keeps the old details and is tried
 * again. Purges the articles that show a listing whose card changed.
 *
 * @since 0.1.0
 */
final class FetchListing implements JobHandler
{
    public const string KEY = 'fetch-listing';

    /** How many times Teme tries the job, as the manifest declares. */
    public const int TRIES = 3;

    public function __construct(
        private Sources $sources,
        private Listings $listings,
        private Uses $uses,
        private CardsChanged $changed,
    ) {}

    public function handle(JobContext $context): void
    {
        $payload = $context->payload();
        $listing = $this->listings->byId((string) ($payload['listing'] ?? $payload['record'] ?? ''));

        if ($listing === null || ! $this->sources->has($listing->source)) {
            return;
        }

        try {
            $this->listings->recordFetched($listing->id, $this->sources->get($listing->source)->fetch($listing->externalId, $listing->country));
            $context->summary(__('Fetched :id.', ['id' => $listing->externalId]));
        } catch (Gone) {
            $this->listings->recordGone($listing->id);
            $context->summary(__(':id is no longer in the store.', ['id' => $listing->externalId]));
        } catch (FetchFailed $failure) {
            $this->listings->recordFailed($listing->id, $failure->getMessage());

            if ($context->attempt() < self::TRIES) {
                throw $failure;
            }

            $context->summary(__('Couldn’t fetch :id: :reason', ['id' => $listing->externalId, 'reason' => $failure->getMessage()]));

            return;
        }

        $items = $this->uses->itemsFor($listing->id);

        if ($items !== []) {
            $this->changed->notify($items);
        }
    }
}
