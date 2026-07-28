<?php

declare(strict_types=1);

namespace SMailer;

/**
 * Balance resource. There is no dedicated balance endpoint — the token balance is
 * read from `GET /api/v1/client`, which this resource wraps for convenience.
 */
final class Balance
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Current token balance for the authenticated client.
     */
    public function get(): int
    {
        return (int) ($this->profile()['token_balance'] ?? 0);
    }

    /**
     * Full client profile (`GET /api/v1/client`): `client_id`, `is_active`,
     * `token_balance`, `created_at`, and `webhook_signing_key` (null when webhook
     * signing is not configured server-side).
     *
     * @return array<string, mixed>
     */
    public function profile(): array
    {
        return $this->client->transport()->request('GET', '/client');
    }
}
