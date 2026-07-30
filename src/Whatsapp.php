<?php

declare(strict_types=1);

namespace SMailer;

/**
 * WhatsApp advanced resource: rich messages (text / media / buttons) and
 * reactions, for WhatsApp senders only.
 *
 * Maps to:
 * - `POST /api/v1/whatsapp/messages`
 * - `POST /api/v1/whatsapp/messages/{id}/reactions`
 */
final class Whatsapp
{
    public function __construct(private readonly Client $client)
    {
    }

    /**
     * Send a rich WhatsApp message. `$params` is forwarded as the JSON body and
     * mirrors the API — `type` selects the variant (`text` | `media` | `buttons`),
     * plus `sender_id` and `recipient`. Prefer the typed helpers below.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed> WhatsappSendResponse (message_id, external_id,
     *                               status, sender, provider_message_id, cost_tokens)
     */
    public function send(array $params): array
    {
        return $this->client->transport()->request('POST', '/whatsapp/messages', null, $params);
    }

    /**
     * Send a plain text WhatsApp message.
     *
     * @return array<string, mixed> WhatsappSendResponse
     */
    public function sendText(string $senderId, string $recipient, string $content): array
    {
        return $this->send([
            'type' => 'text',
            'sender_id' => $senderId,
            'recipient' => $recipient,
            'content' => $content,
        ]);
    }

    /**
     * Send a media message (image / video / audio / document) by URL.
     *
     * @param array{kind: string, url: string, filename?: string, mime_type?: string} $media
     * @return array<string, mixed> WhatsappSendResponse
     */
    public function sendMedia(string $senderId, string $recipient, array $media, ?string $caption = null): array
    {
        $params = [
            'type' => 'media',
            'sender_id' => $senderId,
            'recipient' => $recipient,
            'media' => $media,
        ];
        if ($caption !== null) {
            $params['caption'] = $caption;
        }

        return $this->send($params);
    }

    /**
     * Send interactive reply buttons (1–3).
     *
     * @param list<array{id: string, title: string}> $buttons
     * @return array<string, mixed> WhatsappSendResponse
     */
    public function sendButtons(string $senderId, string $recipient, string $body, array $buttons, ?string $footer = null): array
    {
        $params = [
            'type' => 'buttons',
            'sender_id' => $senderId,
            'recipient' => $recipient,
            'body' => $body,
            'buttons' => $buttons,
        ];
        if ($footer !== null) {
            $params['footer'] = $footer;
        }

        return $this->send($params);
    }

    /**
     * React to a WhatsApp message (outbound or inbound) with an emoji. Pass an
     * empty string to remove an existing reaction.
     *
     * @return array<string, mixed> `{ reacted, message_id, emoji }`
     */
    public function react(string $senderId, string $messageId, string $emoji): array
    {
        return $this->client->transport()->request(
            'POST',
            '/whatsapp/messages/' . rawurlencode($messageId) . '/reactions',
            null,
            ['sender_id' => $senderId, 'emoji' => $emoji],
        );
    }
}
