<?php

/**
 * A job run's context for tests: a payload and an attempt number.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Tests\Support;

use Teme\Contracts\Jobs\JobContext;

/**
 * Hands a handler its payload and attempt, and keeps its progress and summary.
 *
 * @since 0.1.0
 */
final class FakeJobContext implements JobContext
{
    public string $summary = '';

    /** @var list<array{0: int, 1: int}> */
    public array $progress = [];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(private array $payload, private int $attempt = 1) {}

    public function payload(): array
    {
        return $this->payload;
    }

    public function attempt(): int
    {
        return $this->attempt;
    }

    public function progress(int $done, int $total, string $message = ''): void
    {
        $this->progress[] = [$done, $total];
    }

    public function personId(): string
    {
        return 'person1';
    }

    public function summary(string $message): void
    {
        $this->summary = $message;
    }

    public function permissions(): array
    {
        return [];
    }
}
