<?php

declare(strict_types=1);

namespace SMailer\Tests;

use PHPUnit\Framework\TestCase;
use SMailer\Webhook;

final class WebhookTest extends TestCase
{
    public function testSignAndVerifyRoundTrip(): void
    {
        $body = '{"id":"abc","payment_required":false}';
        $key = 'a1b2c3';

        $sig = Webhook::sign($body, $key);

        self::assertSame(64, strlen($sig));
        self::assertTrue(Webhook::verify($body, $sig, $key));
        self::assertFalse(Webhook::verify($body, $sig, 'wrong-key'));
        self::assertFalse(Webhook::verify($body . 'x', $sig, $key));
    }

    public function testParseVerifiesWhenSignatureProvided(): void
    {
        $body = '{"message_id":"m1","status":{"old":"sent","current":"delivered"}}';
        $key = 'signing-key';
        $sig = Webhook::sign($body, $key);

        $parsed = (new Webhook())->parse($body, $sig, $key);

        self::assertSame('m1', $parsed['message_id']);
    }
}
