<?php

declare(strict_types=1);

namespace Metricoa\Laravel\Tests\Unit;

use Metricoa\Laravel\Client\MetricoaClient;
use Metricoa\Laravel\MetricoaManager;
use Metricoa\Laravel\Payload\EventPayloadFactory;
use Metricoa\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Http;

final class MetricoaManagerTest extends TestCase
{
    public function testFlushesAutomaticallyWhenTheBatchIsFull(): void
    {
        Http::fake();

        $manager = $this->manager(batchSize: 2);

        $manager->track('signup', userId: 'u_1');
        self::assertSame(1, $manager->pendingCount());

        $manager->track('order.paid', userId: 'u_1');
        self::assertSame(0, $manager->pendingCount());

        Http::assertSentCount(1);
        Http::assertSent(fn ($request): bool => count($request['events']) === 2);
    }

    public function testKeepsTheBufferWhenTheCollectorFails(): void
    {
        Http::fake(['*' => Http::response('', 503)]);

        $manager = $this->manager();
        $manager->track('signup', userId: 'u_1');
        $manager->flush();

        self::assertSame(1, $manager->pendingCount());
        Http::assertSentCount(1);
    }

    public function testDropsTheOldestEventsWhenTheRetryBufferIsFull(): void
    {
        Http::fake(['*' => Http::response('', 503)]);

        $manager = new MetricoaManager(
            client: new MetricoaClient('https://ingest.test', 'pk_test', 2.0),
            payloads: new EventPayloadFactory,
            enabled: true,
            batchSize: 100,
            maxBuffer: 2,
        );

        foreach (['one', 'two', 'three'] as $event) {
            $manager->track($event, userId: 'u_1');
        }

        $manager->flush();

        self::assertSame(2, $manager->pendingCount());
    }

    public function testDoesNothingWhenDisabled(): void
    {
        Http::fake();

        $manager = new MetricoaManager(
            client: new MetricoaClient('https://ingest.test', 'pk_test', 2.0),
            payloads: new EventPayloadFactory,
            enabled: false,
            batchSize: 1,
        );

        $manager->track('signup');

        self::assertSame(0, $manager->pendingCount());
        self::assertFalse($manager->isEnabled());
        Http::assertNothingSent();
    }

    private function manager(int $batchSize = 100): MetricoaManager
    {
        return new MetricoaManager(
            client: new MetricoaClient('https://ingest.test', 'pk_test', 2.0),
            payloads: new EventPayloadFactory,
            enabled: true,
            batchSize: $batchSize,
        );
    }
}
