<?php

declare(strict_types=1);

namespace SMailer\Exception;

/**
 * Base class for all SDK exceptions.
 *
 * The transport layer maps API error responses (`{error, message, status_code}`)
 * to dedicated subclasses, to be added as the client is implemented:
 * - 401 → AuthenticationException
 * - 403 → ForbiddenException
 * - 400 → BadRequestException / ValidationException
 * - 402 → InsufficientTokensException
 * - 404 → NotFoundException
 * - 429 → RateLimitException  (carries Retry-After)
 * - 5xx → ServerException
 */
class SMailerException extends \RuntimeException
{
    public function __construct(
        string $message = '',
        public readonly ?string $errorCode = null,
        public readonly ?int $statusCode = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
