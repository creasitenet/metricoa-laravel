<?php

declare(strict_types=1);

namespace Metricoa\Laravel\Tests\Unit;

use Metricoa\Laravel\Client\MetricoaClient;
use Metricoa\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class MetricoaClientTest extends TestCase
{
    public function testSendsABatchWithBearerAuth(): void
    {
        Http::fake();

        $client = new MetricoaClient('https://ingest.test', 'pk_test', 2.0);
        $events = [['event' => 'order.paid', 'event_id' => 'abc']];

        self::assertTrue($client->send($events));

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://ingest.test/v1/batch'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Bearer pk_test')
                && $request->hasHeader('Accept', 'application/json')
                && $request['events'] === [['event' => 'order.paid', 'event_id' => 'abc']];
        });
    }

    public function testReturnsFalseOnANonSuccessfulResponse(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $client = new MetricoaClient('https://ingest.test', 'pk_test', 2.0);

        self::assertFalse($client->send([['event' => 'order.paid']]));
    }

    public function testIsANoOpWhenTheSdkIsNotConfigured(): void
    {
        Http::fake();

        $client = new MetricoaClient('', '', 2.0);

        self::assertTrue($client->send([['event' => 'order.paid']]));
        Http::assertNothingSent();
    }

    public function testSwallowsTransportErrors(): void
    {
        Http::fake(static function (): never {
            throw new RuntimeException('collector down');
        });

        $client = new MetricoaClient('https://ingest.test', 'pk_test', 2.0);

        self::assertFalse($client->send([['event' => 'order.paid']]));
    }
}
