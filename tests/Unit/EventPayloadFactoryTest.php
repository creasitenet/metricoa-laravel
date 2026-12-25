<?php

declare(strict_types=1);

namespace Metricoa\Laravel\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use Metricoa\Laravel\Payload\EventPayloadFactory;
use Metricoa\Laravel\Tests\TestCase;
use stdClass;

final class EventPayloadFactoryTest extends TestCase
{
    public function testBuildsTheNativePayload(): void
    {
        $payload = (new EventPayloadFactory)->build(
            event: 'order.paid',
            properties: ['amount' => 99, 'currency' => 'EUR'],
            userId: 'u_123',
            anonymousId: 'anon_1',
            sessionId: 'sess_1',
            channel: 'orders',
            level: 'success',
            message: 'Order paid',
            tags: ['plan' => 'pro'],
            notify: true,
            timestamp: new DateTimeImmutable('2026-12-11 16:00:00', new DateTimeZone('Europe/Paris')),
        );

        self::assertSame('order.paid', $payload['event']);
        self::assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $payload['event_id'],
        );
        self::assertSame('2026-12-11T15:00:00.000Z', $payload['timestamp']);
        self::assertSame('u_123', $payload['user_id']);
        self::assertSame('anon_1', $payload['anonymous_id']);
        self::assertSame('sess_1', $payload['session_id']);
        self::assertSame('orders', $payload['channel']);
        self::assertSame('success', $payload['level']);
        self::assertSame('Order paid', $payload['message']);
        self::assertSame(['plan' => 'pro'], $payload['tags']);
        self::assertSame(['amount' => 99, 'currency' => 'EUR'], $payload['properties']);
        self::assertTrue($payload['notify']);
    }

    public function testOmitsEmptyOptionalFieldsButKeepsAnEmptyPropertiesObject(): void
    {
        $payload = (new EventPayloadFactory)->build(event: 'signup');

        self::assertArrayNotHasKey('user_id', $payload);
        self::assertArrayNotHasKey('tags', $payload);
        self::assertArrayNotHasKey('notify', $payload);
        self::assertInstanceOf(stdClass::class, $payload['properties']);
        self::assertSame('{}', json_encode($payload['properties']));
    }

    public function testKeepsFalseAndZeroValues(): void
    {
        $payload = (new EventPayloadFactory)->build(
            event: 'flag.disabled',
            properties: ['count' => 0],
            notify: false,
        );

        self::assertArrayHasKey('notify', $payload);
        self::assertFalse($payload['notify']);
        self::assertSame(['count' => 0], $payload['properties']);
    }
}
