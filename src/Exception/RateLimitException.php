<?php

declare(strict_types=1);

namespace SMailer\Exception;

/**
 * Thrown on HTTP 429. `retryAfter` is the number of seconds the caller should
 * wait before retrying, parsed from the `Retry-After` response header when present.
 */
final class RateLimitException extends SMailerException
{
    public function __construct(
        string $message = '',
        ?int $statusCode = null,
        public readonly ?int $retryAfter = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 'RATE_LIMIT_EXCEEDED', $statusCode, $previous);
    }
}
