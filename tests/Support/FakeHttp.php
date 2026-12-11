<?php

/**
 * An outbound door for unit tests: canned answers, and a record of what was asked.
 *
 * @package KraftySprouts\ListingCards
 * @since 0.1.0
 */

declare(strict_types=1);

namespace KraftySprouts\ListingCards\Tests\Support;

use Teme\Contracts\Http\HttpAnswer;
use Teme\Contracts\Http\OutboundHttp;
use Teme\Contracts\Http\RequestFailed;

/**
 * Answers GET requests from canned answers by URL prefix, and records each
 * URL asked for. A URL with no answer fails as the real door does.
 *
 * @since 0.1.0
 */
final class FakeHttp implements OutboundHttp
{
    /** @var array<string, array{0: int, 1: string}> */
    private array $answers = [];

    /** @var list<string> */
    private array $sent = [];

    /**
     * Answers any URL that starts with the prefix.
     *
     * @since 0.1.0
     */
    public function answer(string $urlPrefix, int $status, string $body): self
    {
        $this->answers[$urlPrefix] = [$status, $body];

        return $this;
    }

    /**
     * The URLs asked for, in order.
     *
     * @return list<string>
     *
     * @since 0.1.0
     */
    public function sent(): array
    {
        return $this->sent;
    }

    public function get(string $url, array $headers = [], int $timeoutSeconds = 5): HttpAnswer
    {
        $this->sent[] = $url;

        foreach ($this->answers as $prefix => [$status, $body]) {
            if (str_starts_with($url, $prefix)) {
                return new HttpAnswer($status, $body, []);
            }
        }

        throw new RequestFailed('No answer for '.$url);
    }

    public function postJson(string $url, array $json, array $headers = [], int $timeoutSeconds = 5): HttpAnswer
    {
        throw new RequestFailed('Not used');
    }

    public function postForm(string $url, array $fields, array $headers = [], int $timeoutSeconds = 5): HttpAnswer
    {
        throw new RequestFailed('Not used');
    }

    public function postMultipart(string $url, array $fields, array $files, array $headers = [], int $timeoutSeconds = 5): HttpAnswer
    {
        throw new RequestFailed('Not used');
    }

    public function postRaw(string $url, string $body, string $contentType, array $headers = [], int $timeoutSeconds = 5): HttpAnswer
    {
        throw new RequestFailed('Not used');
    }
}
