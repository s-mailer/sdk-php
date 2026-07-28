<?php

declare(strict_types=1);

namespace SMailer;

use SMailer\Exception\SMailerException;

/**
 * Channel resource: list available channels, providers, and senders
 * (`GET /api/v1/channels`). Authentication is optional — without it only public
 * senders are returned; with it, the client's private senders are included too.
 *
 * NOTE: initial scaffold — method body to be implemented.
 */
final class Channel
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * List channels with their providers and senders.
     *
     * @return array<int, array<string, mixed>>
     */
    public function list(): array
    {
        throw new SMailerException('Not implemented yet');
    }
}
