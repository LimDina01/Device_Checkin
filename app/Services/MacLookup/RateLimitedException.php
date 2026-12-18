<?php

namespace App\Services\MacLookup;

use RuntimeException;

/** The controller answered HTTP 429: try again after $retryAfter seconds. */
class RateLimitedException extends RuntimeException
{
    public function __construct(public readonly int $retryAfter = 5)
    {
        parent::__construct("Rate limited, retry after {$retryAfter}s");
    }

    public static function fromHeader(?string $header, int $default = 5): self
    {
        $seconds = is_numeric($header) ? (int) $header : $default;

        return new self(max(1, $seconds));
    }
}
