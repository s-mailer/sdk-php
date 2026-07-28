<?php

declare(strict_types=1);

namespace SMailer;

/**
 * Entry point for the S-Mailer API.
 *
 * ```php
 * $mailer = new \SMailer\Client('CLT-XXXX', 'your-secret');
 * $mailer->messages->send(/* ... *\/);
 * ```
 *
 * Authentication uses the `X-Client-ID` / `X-Client-Secret` header pair on every
 * request. A PSR-18 HTTP client and PSR-17 factories may be injected; when omitted
 * the SDK discovers them (e.g. Guzzle) from the installed packages.
 *
 * NOTE: initial scaffold — resource methods are stubs to be implemented.
 */
final class Client
{
    public const DEFAULT_BASE_URL = 'https://api.mailer.smartek.co.mz';

    public readonly Message $messages;
    public readonly Balance $balance;
    public readonly Channel $channels;
    public readonly Webhook $webhooks;

    /**
     * @param string $clientId     The account identifier (sent as `X-Client-ID`).
     * @param string $clientSecret The API secret (sent as `X-Client-Secret`).
     * @param array{baseUrl?: string, timeout?: int, maxRetries?: int} $options
     */
    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly array $options = [],
    ) {
        $this->messages = new Message($this);
        $this->balance = new Balance($this);
        $this->channels = new Channel($this);
        $this->webhooks = new Webhook($this);
    }

    public function baseUrl(): string
    {
        return rtrim($this->options['baseUrl'] ?? self::DEFAULT_BASE_URL, '/');
    }

    /**
     * The authentication headers attached to every authenticated request.
     *
     * @return array<string, string>
     */
    public function authHeaders(): array
    {
        return [
            'X-Client-ID' => $this->clientId,
            'X-Client-Secret' => $this->clientSecret,
        ];
    }
}
