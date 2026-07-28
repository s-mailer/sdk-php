<?php

declare(strict_types=1);

namespace SMailer;

use SMailer\Exception\SMailerException;

/**
 * Webhook helpers: verify the `X-Mailer-Signature` header and parse the payload.
 *
 * S-Mailer signs every webhook (inbound + status) as
 * `hex(HMAC-SHA256(webhook_signing_key, raw_request_body))`. The signing key is
 * the `webhook_signing_key` returned by `GET /api/v1/client`. Verify over the RAW
 * request body, before JSON-decoding it.
 *
 * Signature verification is implemented here (no HTTP required); parsing helpers
 * are thin conveniences over the two documented payload shapes.
 */
final class Webhook
{
    public const SIGNATURE_HEADER = 'X-Mailer-Signature';

    public function __construct(private readonly ?Client $client = null)
    {
    }

    /**
     * Constant-time check that `$signature` matches `$rawBody` under `$signingKey`.
     */
    public static function verify(string $rawBody, string $signature, string $signingKey): bool
    {
        $expected = hash_hmac('sha256', $rawBody, $signingKey);

        return hash_equals($expected, $signature);
    }

    /**
     * Compute the signature value for a raw body (mirrors the server).
     */
    public static function sign(string $rawBody, string $signingKey): string
    {
        return hash_hmac('sha256', $rawBody, $signingKey);
    }

    /**
     * Decode a webhook body, optionally verifying its signature first. Pass the
     * `X-Mailer-Signature` header value and your signing key to enforce it.
     *
     * @return array<string, mixed>
     */
    public function parse(string $rawBody, ?string $signature = null, ?string $signingKey = null): array
    {
        if ($signature !== null && $signingKey !== null && !self::verify($rawBody, $signature, $signingKey)) {
            throw new SMailerException('Webhook signature verification failed');
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);

        return $decoded;
    }
}
