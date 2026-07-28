# S-Mailer PHP SDK

PHP SDK for the [S-Mailer](https://mailer.smartek.co.mz) API — send messages across SMS, email, WhatsApp and more, list sent/received messages, check your balance, and verify webhooks.

> **Status: early scaffold.** The package structure, webhook verification, and CI are in place; the HTTP resource methods are being implemented. APIs may change before `1.0.0`.

## Requirements

- PHP 8.1+
- A [PSR-18](https://www.php-fig.org/psr/psr-18/) HTTP client and [PSR-17](https://www.php-fig.org/psr/psr-17/) factories (e.g. Guzzle)

## Installation

```bash
composer require s-mailer/sdk
```

If you don't already have a PSR-18 client installed:

```bash
composer require guzzlehttp/guzzle
```

## Authentication

Every request authenticates with your `X-Client-ID` / `X-Client-Secret` pair. Find them in your [S-Mailer dashboard](https://mailer.smartek.co.mz).

```php
$mailer = new \SMailer\Client('CLT-XXXXXXXX', 'your-api-secret');
```

## Usage

### Send a message

```php
$result = $mailer->messages->send([
    'sender'    => 'sms-co1-xxxxxxxx',
    'recipients' => [
        '+258841234567',
        ['phone' => '+258842000001', 'data' => ['name' => 'Alice']],
    ],
    'content_template' => 'Hi ${name}, your code is ${code}.',
    // 'channel' => 'sms', 'provider' => 'sms-co1',  // alternatives to `sender`
    // 'campaign_id' => 'promo-2026',
    // 'webhook_url' => 'https://your-app.com/webhooks/status',
]);
// => ['message_id' => ..., 'external_id' => ..., 'total_cost_tokens' => ...]
```

### List and fetch messages

```php
$sent = $mailer->messages->listOutbound(['status' => 'delivered', 'channel' => 'sms', 'limit' => 50]);
$received = $mailer->messages->listInbound(['limit' => 50]);
$one = $mailer->messages->get($messageId);   // outbound or inbound; see `direction`
```

### Retrigger / delete

```php
$mailer->messages->retrigger($inboundId); // unlock + re-deliver a locked (unpaid) inbound
$mailer->messages->delete($messageId);    // delete an outbound or paid inbound message
```

### Balance, profile, channels

```php
$tokens   = $mailer->balance->get();       // int
$profile  = $mailer->balance->profile();   // includes webhook_signing_key
$channels = $mailer->channels->list();     // public senders + your private ones (authenticated)
```

## Webhooks

S-Mailer signs every webhook it sends with `X-Mailer-Signature: hex(HMAC-SHA256(webhook_signing_key, raw_body))`. Your `webhook_signing_key` comes from `GET /api/v1/client` (`$mailer->balance->profile()`). **Verify over the raw request body, before decoding it.**

```php
$raw = file_get_contents('php://input');
$sig = $_SERVER['HTTP_X_MAILER_SIGNATURE'] ?? '';

$event = (new \SMailer\Webhook())->parse($raw, $sig, $signingKey); // throws on bad signature
if (($event['payment_required'] ?? false) === false) {
    // handle inbound message / status update
}
```

Two payload shapes are delivered, distinguished by their fields:

- **Inbound:** `{ id, from, to, channel, body, received_at, sender_id, client_id, payment_required }`
- **Status:** `{ message_id, recipient, status: { old, current }, error_code, timestamp }`

## Errors

Non-2xx responses raise a `\SMailer\Exception\SMailerException` (or a specific subclass) carrying the API `error` code and HTTP `status_code`, including:

| Status | `error`                | Meaning                              |
|--------|------------------------|--------------------------------------|
| 401    | `AUTHENTICATION_FAILED`| Missing/invalid credentials          |
| 403    | `FORBIDDEN`            | Suspended, or key lacks permission   |
| 400    | `BAD_REQUEST` / `VALIDATION_ERROR` | Invalid request          |
| 402    | `INSUFFICIENT_TOKENS`  | Balance too low                      |
| 404    | `NOT_FOUND`            | Not found / not yours                |
| 429    | `RATE_LIMIT_EXCEEDED`  | Rate limited (see `Retry-After`)     |

## License

MIT — see [LICENSE](LICENSE).
