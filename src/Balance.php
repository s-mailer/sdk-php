<?php

declare(strict_types=1);

namespace SMailer;

use SMailer\Exception\SMailerException;

/**
 * Balance resource. There is no dedicated balance endpoint — the token balance is
 * read from `GET /api/v1/client`, which this resource wraps for convenience.
 *
 * NOTE: initial scaffold — method body to be implemented.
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
        throw new SMailerException('Not implemented yet');
    }

    /**
     * Full client profile (`GET /api/v1/client`), including `token_balance` and
     * `webhook_signing_key`.
     *
     * @return array<string, mixed>
     */
    public function profile(): array
    {
        throw new SMailerException('Not implemented yet');
    }
}
