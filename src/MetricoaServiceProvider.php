<?php

declare(strict_types=1);

namespace Metricoa\Laravel;

use Metricoa\Laravel\Client\MetricoaClient;
use Metricoa\Laravel\Http\Middleware\FlushEvents;
use Metricoa\Laravel\Payload\EventPayloadFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;

final class MetricoaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/metricoa-sdk.php', 'metricoa-sdk');

        $this->app->singleton(EventPayloadFactory::class);

        $this->app->singleton(MetricoaClient::class, static function (Application $app): MetricoaClient {
            return new MetricoaClient(
                ingestUrl: (string) config('metricoa-sdk.ingest_url'),
                key: (string) config('metricoa-sdk.key'),
                timeoutSeconds: (float) config('metricoa-sdk.timeout'),
            );
        });

        $this->app->singleton(MetricoaManager::class, static function (Application $app): MetricoaManager {
            return new MetricoaManager(
                client: $app->make(MetricoaClient::class),
                payloads: $app->make(EventPayloadFactory::class),
                enabled: (bool) config('metricoa-sdk.enabled'),
                batchSize: (int) config('metricoa-sdk.batch_size'),
            );
        });

        $this->app->alias(MetricoaManager::class, 'metricoa.sdk');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/metricoa-sdk.php' => config_path('metricoa-sdk.php'),
            ], 'metricoa-config');
        }

        if (! config('metricoa-sdk.enabled')) {
            return;
        }

        // Global middleware, not `pushMiddlewareToGroup('web')`: package
        // providers can boot after the route groups have been resolved, in
        // which case the group push silently never applies. The middleware
        // skips health/profiler paths via `skip_paths`.
        /** @var \Illuminate\Foundation\Http\Kernel $kernel */
        $kernel = $this->app->make(Kernel::class);
        $kernel->pushMiddleware(FlushEvents::class);
    }
}
