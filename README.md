# Metricoa — Laravel SDK

Small Laravel client for **Metricoa**: buffer product events, flush them
after the response, and never let a slow collector break the host app.

## Requirements

- PHP 8.2+
- Laravel 12 or 13

## Installation

```bash
composer require creasitenet/metricoa-laravel
```

Laravel discovers the service provider automatically. The facade is available
as `Metricoa`.

## Configuration

```env
METRICOA_ENABLED=true
METRICOA_URL=https://metricoa.com
METRICOA_KEY=pk_live_...
METRICOA_ENVIRONMENT=production
METRICOA_SERVICE=my-laravel-app
# optional
METRICOA_BATCH_SIZE=100
METRICOA_TIMEOUT=2
```

Publish the config if needed:

```bash
php artisan vendor:publish --tag=metricoa-config
```

The package config key is `metricoa-sdk` (file
`config/metricoa-sdk.php`). It is deliberately distinct from
`metricoa`, which host apps may already use for their own product
configuration.

If `METRICOA_URL` or `METRICOA_KEY` is empty, the SDK is a no-op.
That keeps local and test environments safe by default.

## Usage

```php
use Metricoa\Laravel\Facades\Metricoa;

Metricoa::track('order.paid', [
    'amount' => 99,
    'currency' => 'EUR',
], userId: $user->id);

Metricoa::track('signup', [
    'plan' => 'free',
], userId: $user->id, channel: 'auth', message: 'User signed up');
```

The current user ID is added automatically when `userId` is omitted and the
request is authenticated.

Events are buffered in memory and flushed:

- after the response (`terminate` middleware);
- when the buffer reaches `METRICOA_BATCH_SIZE`;
- manually with `Metricoa::flush()`.

The SDK sends one `POST /v1/batch` request with a short timeout. Failures are
logged and the buffer is kept (bounded) for a later flush; they never throw.

## Event shape

```json
{
  "event": "order.paid",
  "event_id": "uuid",
  "timestamp": "2026-12-11T16:00:00.000Z",
  "user_id": "u_123",
  "channel": "orders",
  "level": "default",
  "message": "Order paid",
  "properties": { "amount": 99 },
  "tags": { "plan": "pro" }
}
```

`event_id` is generated client-side. The gateway deduplicates retries with the
same ID for 24 hours (process-local in the current v0 gateway).

## Reliability and limits

- Delivery is best-effort and non-blocking: one attempt per flush.
- The retry buffer is in memory and bounded; if the PHP process ends after a
  failure, buffered events are lost.
- Queue-based delivery and `identify()` / profiles are not in v0.

## Local development

For maintainers working from the monorepo, point a local path repository at
this package. Do not commit path repositories to production branches.

```json
"repositories": [
    {
        "type": "path",
        "url": "../../packages/metricoa-laravel",
        "options": { "symlink": true }
    }
]
```

Run the package tests:

```bash
composer install
vendor/bin/phpunit
```

## License

MIT. See [LICENSE](LICENSE).
