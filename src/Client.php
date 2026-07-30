<?php

declare(strict_types=1);

namespace SMailer;

use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use SMailer\Http\Transport;

/**
 * Entry point for the S-Mailer API.
 *
 * ```php
 * $mailer = new \SMailer\Client('CLT-XXXX', 'your-secret');
 * $result = $mailer->messages->send([
 *     'sender' => 'sms-co1-xxxxxxxx',
 *     'recipient' => '+258841234567',
 *     'content' => 'Hello!',
 * ]);
 * ```
 *
 * Authentication uses the `X-Client-ID` / `X-Client-Secret` header pair on every
 * request. A PSR-18 HTTP client and PSR-17 factories may be injected via
 * `$options`; when omitted they are auto-discovered (e.g. Guzzle) from the
 * installed packages.
 */
final class Client
{
    public const DEFAULT_BASE_URL = 'https://api.mailer.smartek.co.mz';

    public readonly Message $messages;
    public readonly Balance $balance;
    public readonly Channel $channels;
    public readonly Whatsapp $whatsapp;
    public readonly Webhook $webhooks;

    private ?Transport $transport = null;

    /**
     * @param string $clientId     The account identifier (sent as `X-Client-ID`).
     * @param string $clientSecret The API secret (sent as `X-Client-Secret`).
     * @param array{
     *     baseUrl?: string,
     *     maxRetries?: int,
     *     httpClient?: ClientInterface,
     *     requestFactory?: RequestFactoryInterface,
     *     streamFactory?: StreamFactoryInterface
     * } $options
     */
    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly array $options = [],
    ) {
        $this->messages = new Message($this);
        $this->balance = new Balance($this);
        $this->channels = new Channel($this);
        $this->whatsapp = new Whatsapp($this);
        $this->webhooks = new Webhook();
    }

    public function baseUrl(): string
    {
        return rtrim($this->options['baseUrl'] ?? self::DEFAULT_BASE_URL, '/');
    }

    /**
     * The shared HTTP transport, built lazily from injected or discovered PSR
     * implementations.
     *
     * @internal
     */
    public function transport(): Transport
    {
        if ($this->transport !== null) {
            return $this->transport;
        }

        $httpClient = $this->options['httpClient'] ?? Psr18ClientDiscovery::find();
        $requestFactory = $this->options['requestFactory'] ?? Psr17FactoryDiscovery::findRequestFactory();
        $streamFactory = $this->options['streamFactory'] ?? Psr17FactoryDiscovery::findStreamFactory();

        return $this->transport = new Transport(
            $httpClient,
            $requestFactory,
            $streamFactory,
            $this->baseUrl(),
            $this->authHeaders(),
            $this->options['maxRetries'] ?? 2,
        );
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
