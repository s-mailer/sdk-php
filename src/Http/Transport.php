<?php

declare(strict_types=1);

namespace SMailer\Http;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use SMailer\Exception\NetworkException;
use SMailer\Exception\SMailerException;

/**
 * PSR-18/17 HTTP transport for the S-Mailer API.
 *
 * Sends authenticated JSON requests against `{baseUrl}/api/v1`, decodes the JSON
 * response, and maps non-2xx responses to {@see SMailerException} subclasses.
 * Retries idempotent-safe failures (network errors, 429, and 5xx) with an
 * exponential backoff, honouring `Retry-After` on 429 when present.
 *
 * @internal
 */
final class Transport
{
    private const API_PREFIX = '/api/v1';

    /**
     * @param array<string, string> $authHeaders
     */
    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly string $baseUrl,
        private readonly array $authHeaders,
        private readonly int $maxRetries = 2,
    ) {
    }

    /**
     * Perform a request and return the decoded JSON body as an associative array.
     *
     * @param array<string, mixed>|null $query request query parameters (nulls skipped)
     * @param array<string, mixed>|null $body  JSON request body
     *
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, ?array $query = null, ?array $body = null): array
    {
        $url = $this->buildUrl($path, $query);
        $request = $this->requestFactory->createRequest($method, $url)
            ->withHeader('Accept', 'application/json');

        foreach ($this->authHeaders as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        if ($body !== null) {
            $json = json_encode($body, JSON_THROW_ON_ERROR);
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streamFactory->createStream($json));
        }

        $attempt = 0;

        while (true) {
            try {
                $response = $this->httpClient->sendRequest($request);
            } catch (NetworkExceptionInterface $e) {
                if ($attempt < $this->maxRetries) {
                    $this->backoff($attempt++);

                    continue;
                }

                throw new NetworkException('Network error contacting the S-Mailer API: ' . $e->getMessage(), null, null, $e);
            } catch (ClientExceptionInterface $e) {
                throw new NetworkException('HTTP transport error: ' . $e->getMessage(), null, null, $e);
            }

            $status = $response->getStatusCode();

            if ($status === 429 || $status >= 500) {
                if ($attempt < $this->maxRetries) {
                    $this->backoff($attempt++, $this->retryAfter($response));

                    continue;
                }
            }

            return $this->handle($response, $status);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function handle(ResponseInterface $response, int $status): array
    {
        $raw = (string) $response->getBody();

        if ($status >= 200 && $status < 300) {
            if ($raw === '') {
                return [];
            }

            /** @var array<string, mixed> $decoded */
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

            return $decoded;
        }

        /** @var array{error?: string, message?: string}|null $body */
        $body = $raw === '' ? null : json_decode($raw, true);

        throw SMailerException::fromResponse(
            $status,
            is_array($body) ? $body : null,
            $this->retryAfter($response),
        );
    }

    /**
     * @param array<string, mixed>|null $query
     */
    private function buildUrl(string $path, ?array $query): string
    {
        $url = $this->baseUrl . self::API_PREFIX . '/' . ltrim($path, '/');

        if ($query !== null) {
            $filtered = array_filter($query, static fn ($v): bool => $v !== null);
            if ($filtered !== []) {
                $url .= '?' . http_build_query($filtered);
            }
        }

        return $url;
    }

    private function retryAfter(ResponseInterface $response): ?int
    {
        $header = $response->getHeaderLine('Retry-After');

        return is_numeric($header) ? (int) $header : null;
    }

    private function backoff(int $attempt, ?int $retryAfterSeconds = null): void
    {
        if ($retryAfterSeconds !== null && $retryAfterSeconds > 0) {
            usleep(min($retryAfterSeconds, 30) * 1_000_000);

            return;
        }

        // 200ms, 400ms, 800ms, ... capped at 5s.
        $delayMs = min(200 * (2 ** $attempt), 5_000);
        usleep($delayMs * 1_000);
    }
}
