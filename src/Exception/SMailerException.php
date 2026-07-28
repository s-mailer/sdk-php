<?php

declare(strict_types=1);

namespace SMailer\Exception;

/**
 * Base class for all SDK exceptions.
 *
 * The transport layer maps API error responses (`{error, message, status_code}`)
 * to dedicated subclasses via {@see SMailerException::fromResponse()}:
 * - 401 → AuthenticationException  (`AUTHENTICATION_FAILED`)
 * - 403 → ForbiddenException       (`FORBIDDEN`)
 * - 400 → BadRequestException / ValidationException
 * - 402 → InsufficientTokensException (`INSUFFICIENT_TOKENS`)
 * - 404 → NotFoundException        (`NOT_FOUND`)
 * - 429 → RateLimitException       (`RATE_LIMIT_EXCEEDED`, carries Retry-After)
 * - 5xx → ServerException
 *
 * Network/transport failures raise {@see NetworkException}.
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

    /**
     * Build the appropriate exception for an API error response.
     *
     * @param array{error?: string, message?: string}|null $body
     */
    public static function fromResponse(int $status, ?array $body, ?int $retryAfter = null): self
    {
        $code = $body['error'] ?? null;
        $message = $body['message'] ?? "Request failed with status {$status}";

        return match ($code) {
            'AUTHENTICATION_FAILED' => new AuthenticationException($message, $code, $status),
            'FORBIDDEN' => new ForbiddenException($message, $code, $status),
            'VALIDATION_ERROR' => new ValidationException($message, $code, $status),
            'BAD_REQUEST' => new BadRequestException($message, $code, $status),
            'INSUFFICIENT_TOKENS' => new InsufficientTokensException($message, $code, $status),
            'NOT_FOUND' => new NotFoundException($message, $code, $status),
            'RATE_LIMIT_EXCEEDED' => new RateLimitException($message, $status, $retryAfter),
            default => $status >= 500
                ? new ServerException($message, $code, $status)
                : new self($message, $code, $status),
        };
    }
}
