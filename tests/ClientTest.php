<?php

declare(strict_types=1);

namespace SMailer\Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use SMailer\Client;
use SMailer\Exception\InsufficientTokensException;
use SMailer\Exception\NotFoundException;
use SMailer\Exception\RateLimitException;
use SMailer\Exception\ValidationException;

final class ClientTest extends TestCase
{
    /** @var list<array{request: RequestInterface}> */
    private array $history = [];

    /**
     * @param list<Response> $responses
     */
    private function client(array $responses, int $maxRetries = 2): Client
    {
        $this->history = [];
        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));

        $factory = new HttpFactory();

        return new Client('CLT-TEST', 'secret-xyz', [
            'httpClient' => new GuzzleClient(['handler' => $stack]),
            'requestFactory' => $factory,
            'streamFactory' => $factory,
            'maxRetries' => $maxRetries,
        ]);
    }

    private function lastRequest(): RequestInterface
    {
        return $this->history[array_key_last($this->history)]['request'];
    }

    private function json(mixed $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    public function testSendPostsJsonBodyWithAuthHeaders(): void
    {
        $client = $this->client([
            new Response(200, ['Content-Type' => 'application/json'], $this->json([
                'message_id' => 'msg-1',
                'external_id' => 'ext-1',
                'status' => 'queued',
                'sender' => 'sms-co1-abc',
                'recipients_count' => 1,
                'total_cost_tokens' => 2,
                'created_at' => '2026-07-28T00:00:00Z',
            ])),
        ]);

        $result = $client->messages->send([
            'sender' => 'sms-co1-abc',
            'recipient' => '+258841234567',
            'content' => 'Hi',
        ]);

        self::assertSame('msg-1', $result['message_id']);

        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/api/v1/send', $request->getUri()->getPath());
        self::assertSame('CLT-TEST', $request->getHeaderLine('X-Client-ID'));
        self::assertSame('secret-xyz', $request->getHeaderLine('X-Client-Secret'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));

        $body = json_decode((string) $request->getBody(), true);
        self::assertSame('+258841234567', $body['recipient']);
    }

    public function testListOutboundSendsQueryParams(): void
    {
        $client = $this->client([
            new Response(200, [], $this->json([
                'messages' => [],
                'pagination' => ['limit' => 50, 'offset' => 0, 'total' => 0],
            ])),
        ]);

        $client->messages->listOutbound(['status' => 'delivered', 'channel' => 'sms', 'limit' => 50]);

        $uri = $this->lastRequest()->getUri();
        self::assertSame('/api/v1/messages/outbound', $uri->getPath());
        parse_str($uri->getQuery(), $q);
        self::assertSame('delivered', $q['status']);
        self::assertSame('sms', $q['channel']);
        self::assertSame('50', $q['limit']);
    }

    public function testGetEncodesIdInPath(): void
    {
        $client = $this->client([
            new Response(200, [], $this->json(['id' => 'abc', 'direction' => 'outbound', 'created_at' => 'x', 'metadata' => null])),
        ]);

        $msg = $client->messages->get('abc');

        self::assertSame('outbound', $msg['direction']);
        self::assertSame('/api/v1/message/abc', $this->lastRequest()->getUri()->getPath());
    }

    public function testDeleteReturnsBool(): void
    {
        $client = $this->client([
            new Response(200, [], $this->json(['id' => 'abc', 'direction' => 'outbound', 'deleted' => true])),
        ]);

        self::assertTrue($client->messages->delete('abc'));
        self::assertSame('DELETE', $this->lastRequest()->getMethod());
    }

    public function testBalanceGetReadsTokenBalance(): void
    {
        $client = $this->client([
            new Response(200, [], $this->json([
                'client_id' => 'CLT-TEST',
                'is_active' => true,
                'token_balance' => 4200,
                'created_at' => 'x',
                'webhook_signing_key' => 'deadbeef',
            ])),
        ]);

        self::assertSame(4200, $client->balance->get());
    }

    public function testChannelsListUnwrapsChannels(): void
    {
        $client = $this->client([
            new Response(200, [], $this->json(['channels' => [['code' => 'sms', 'name' => 'SMS', 'description' => '', 'providers' => []]]])),
        ]);

        $channels = $client->channels->list();

        self::assertCount(1, $channels);
        self::assertSame('sms', $channels[0]['code']);
    }

    public function testInsufficientTokensMapsTo402Exception(): void
    {
        $client = $this->client([
            new Response(402, [], $this->json(['error' => 'INSUFFICIENT_TOKENS', 'message' => 'broke', 'status_code' => 402])),
        ]);

        $this->expectException(InsufficientTokensException::class);
        $client->messages->send(['sender' => 's', 'recipient' => 'r', 'content' => 'c']);
    }

    public function testNotFoundMaps(): void
    {
        $client = $this->client([
            new Response(404, [], $this->json(['error' => 'NOT_FOUND', 'message' => 'nope', 'status_code' => 404])),
        ]);

        $this->expectException(NotFoundException::class);
        $client->messages->get('missing');
    }

    public function testValidationErrorMaps(): void
    {
        $client = $this->client([
            new Response(400, [], $this->json(['error' => 'VALIDATION_ERROR', 'message' => 'bad', 'status_code' => 400])),
        ]);

        try {
            $client->messages->send([]);
            self::fail('expected exception');
        } catch (ValidationException $e) {
            self::assertSame('VALIDATION_ERROR', $e->errorCode);
            self::assertSame(400, $e->statusCode);
        }
    }

    public function testRateLimitCarriesRetryAfterAfterRetriesExhausted(): void
    {
        $client = $this->client([
            new Response(429, ['Retry-After' => '1'], $this->json(['error' => 'RATE_LIMIT_EXCEEDED', 'message' => 'slow down', 'status_code' => 429])),
            new Response(429, ['Retry-After' => '7'], $this->json(['error' => 'RATE_LIMIT_EXCEEDED', 'message' => 'slow down', 'status_code' => 429])),
            new Response(429, ['Retry-After' => '9'], $this->json(['error' => 'RATE_LIMIT_EXCEEDED', 'message' => 'slow down', 'status_code' => 429])),
        ], maxRetries: 0);

        try {
            $client->channels->list();
            self::fail('expected exception');
        } catch (RateLimitException $e) {
            self::assertSame(429, $e->statusCode);
            self::assertSame(1, $e->retryAfter);
        }
    }

    public function testRetriesThenSucceeds(): void
    {
        $client = $this->client([
            new Response(503, [], ''),
            new Response(200, [], $this->json(['channels' => []])),
        ], maxRetries: 2);

        // Retry-After absent → falls back to exponential backoff; keep the wait tiny.
        $channels = $client->channels->list();

        self::assertSame([], $channels);
        self::assertCount(2, $this->history);
    }
}
