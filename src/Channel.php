<?php

declare(strict_types=1);

namespace SMailer;

/**
 * Channel resource: list available channels, providers, and senders
 * (`GET /api/v1/channels`). Authentication is optional — without it only public
 * senders are returned; with it, the client's private senders are included too.
 */
final class Channel
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * List channels with their providers and senders.
     *
     * @return array<int, array<string, mixed>> array of ChannelInfo
     */
    public function list(): array
    {
        $response = $this->client->transport()->request('GET', '/channels');

        /** @var array<int, array<string, mixed>> $channels */
        $channels = $response['channels'] ?? [];

        return $channels;
    }
}
