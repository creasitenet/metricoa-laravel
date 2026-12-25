<?php

declare(strict_types=1);

namespace Metricoa\Laravel\Tests\Feature;

use Metricoa\Laravel\MetricoaManager;
use Metricoa\Laravel\Facades\Metricoa;
use Metricoa\Laravel\Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

final class ServiceProviderTest extends TestCase
{
    public function testMergesThePackageConfigurationAndResolvesTheFacade(): void
    {
        self::assertSame('https://ingest.test', config('metricoa-sdk.ingest_url'));
        self::assertSame('pk_test', config('metricoa-sdk.key'));
        self::assertInstanceOf(MetricoaManager::class, Metricoa::getFacadeRoot());
    }

    public function testFlushesTrackedEventsAfterTheResponse(): void
    {
        Http::fake();

        Route::get('/track-test', static function (): string {
            Metricoa::track('order.paid', ['amount' => 99], userId: 'u_123');

            return 'ok';
        });

        $this->get('/track-test')->assertOk();

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://ingest.test/v1/batch'
                && $request['events'][0]['event'] === 'order.paid'
                && $request['events'][0]['user_id'] === 'u_123';
        });
    }

    public function testSkipsConfiguredPaths(): void
    {
        Http::fake();
        config(['metricoa-sdk.skip_paths' => ['up']]);

        Route::get('/up', static function (): string {
            Metricoa::track('health.ping', userId: 'u_123');

            return 'ok';
        });

        $this->get('/up')->assertOk();

        self::assertSame(1, app(MetricoaManager::class)->pendingCount());
        Http::assertNothingSent();
    }
}
