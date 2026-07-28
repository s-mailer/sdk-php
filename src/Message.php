<?php

declare(strict_types=1);

namespace SMailer;

use SMailer\Exception\SMailerException;

/**
 * Message resource: send, list, fetch, retrigger, and delete messages.
 *
 * Maps to:
 * - `POST   /api/v1/send`
 * - `GET    /api/v1/messages/outbound`
 * - `GET    /api/v1/messages/inbound`
 * - `GET    /api/v1/message/{id}`
 * - `POST   /api/v1/message/{id}/retrigger`
 * - `DELETE /api/v1/message/{id}`
 *
 * NOTE: initial scaffold — method bodies to be implemented.
 */
final class Message
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Send a message to one or more recipients.
     *
     * @param array<string, mixed> $params channel/provider/sender, recipient(s),
     *                                      content or content_template, campaign_id,
     *                                      webhook_url.
     * @return array<string, mixed>
     */
    public function send(array $params): array
    {
        throw new SMailerException('Not implemented yet');
    }

    /**
     * List sent messages (paginated; filter by status/channel).
     *
     * @param array{limit?: int, offset?: int, status?: string, channel?: string} $query
     * @return array<string, mixed>
     */
    public function listOutbound(array $query = []): array
    {
        throw new SMailerException('Not implemented yet');
    }

    /**
     * List received messages (paginated).
     *
     * @param array{limit?: int, offset?: int} $query
     * @return array<string, mixed>
     */
    public function listInbound(array $query = []): array
    {
        throw new SMailerException('Not implemented yet');
    }

    /**
     * Fetch a single message (outbound or inbound) by UUID.
     *
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        throw new SMailerException('Not implemented yet');
    }

    /**
     * Retrigger a locked (unpaid) inbound message: charge and re-deliver it.
     *
     * @return array<string, mixed>
     */
    public function retrigger(string $id): array
    {
        throw new SMailerException('Not implemented yet');
    }

    /**
     * Delete a message (outbound or inbound) by UUID.
     */
    public function delete(string $id): bool
    {
        throw new SMailerException('Not implemented yet');
    }
}
