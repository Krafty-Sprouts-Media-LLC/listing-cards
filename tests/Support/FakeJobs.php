<?php

/**
 * A jobs door for tests: records what was queued and runs nothing.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Tests\Support;

use Teme\Contracts\Jobs\Jobs;
use Teme\Contracts\Jobs\QueueOptions;

/**
 * Records each queued job's key, payload and options, and runs nothing.
 *
 * @since 0.1.0
 */
final class FakeJobs implements Jobs
{
    /** @var list<array{key: string, payload: array<string, mixed>, options: ?QueueOptions}> */
    public array $queued = [];

    /** @var (\Closure(string, array<string, mixed>): void)|null runs as each job is queued, to see the state at that moment */
    public ?\Closure $onQueue = null;

    public function queue(string $key, array $payload = [], ?string $label = null, ?QueueOptions $options = null): string
    {
        $this->queued[] = ['key' => $key, 'payload' => $payload, 'options' => $options];

        if ($this->onQueue !== null) {
            ($this->onQueue)($key, $payload);
        }

        return 'run'.count($this->queued);
    }

    /**
     * The payloads queued under one key, in order.
     *
     * @return list<array<string, mixed>>
     */
    public function payloads(string $key): array
    {
        return array_values(array_map(fn (array $job): array => $job['payload'], array_filter($this->queued, fn (array $job): bool => $job['key'] === $key)));
    }
}
