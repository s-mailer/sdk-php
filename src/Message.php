<?php

declare(strict_types=1);

namespace SMailer;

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
 */
final class Message
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Send a message to one or more recipients.
     *
     * The `$params` map is forwarded as the JSON body and mirrors the API:
     * `sender` (or `channel` + `provider`), `recipient` and/or `recipients`,
     * `content` or `content_template`, plus optional `campaign_id` and
     * `webhook_url`. Each `recipients` element is either a plain address string
     * or a map with a `phone`/`email`/`value` key and an optional `data` map for
     * template substitutions.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed> SendMessageResponse (message_id, external_id,
     *                               status, sender, recipients_count,
     *                               total_outbound_cost_tokens, created_at)
     */
    public function send(array $params): array
    {
        return $this->client->transport()->request('POST', '/send', null, $params);
    }

    /**
     * List sent messages (paginated; filter by status/channel).
     *
     * @param array{limit?: int, offset?: int, status?: string, channel?: string} $query
     * @return array<string, mixed> `{ messages: OutboundMessageSummary[], pagination }`
     */
    public function listOutbound(array $query = []): array
    {
        return $this->client->transport()->request('GET', '/messages/outbound', $query);
    }

    /**
     * List received messages (paginated).
     *
     * @param array{limit?: int, offset?: int} $query
     * @return array<string, mixed> `{ messages: InboundMessageSummary[], pagination }`
     */
    public function listInbound(array $query = []): array
    {
        return $this->client->transport()->request('GET', '/messages/inbound', $query);
    }

    /**
     * Fetch a single message (outbound or inbound) by UUID. Inspect `direction`
     * to tell them apart.
     *
     * @return array<string, mixed> GetMessageResponse
     */
    public function get(string $id): array
    {
        return $this->client->transport()->request('GET', '/message/' . rawurlencode($id));
    }

    /**
     * Retrigger a locked (unpaid) inbound message: charge the inbound cost and
     * re-deliver its full payload to your webhook.
     *
     * @return array<string, mixed> RetriggerMessageResponse (success, charged,
     *                               delivered_to, token_balance, ...)
     */
    public function retrigger(string $id): array
    {
        return $this->client->transport()->request('POST', '/message/' . rawurlencode($id) . '/retrigger');
    }

    /**
     * Delete a message (outbound, or a paid inbound) by UUID. Deleting a locked
     * (unpaid) inbound is refused by the API with a 400.
     */
    public function delete(string $id): bool
    {
        $response = $this->client->transport()->request('DELETE', '/message/' . rawurlencode($id));

        return (bool) ($response['deleted'] ?? true);
    }
}
