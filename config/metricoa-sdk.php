<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Enable / disable
    |--------------------------------------------------------------------------
    |
    | The client is a no-op when disabled or when the key/URL are missing.
    | That makes local/testing environments safe by default.
    |
    */

    'enabled' => (bool) env('METRICOA_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Ingest endpoint
    |--------------------------------------------------------------------------
    |
    | Base URL of the Metricoa gateway (no trailing slash), e.g.
    | https://metricoa.com
    |
    */

    'ingest_url' => rtrim((string) env('METRICOA_URL', ''), '/'),

    'key' => (string) env('METRICOA_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Event context
    |--------------------------------------------------------------------------
    */

    'service' => (string) env('METRICOA_SERVICE', env('APP_NAME', 'laravel')),

    'environment' => (string) env('METRICOA_ENVIRONMENT', env('APP_ENV', 'production')),

    /*
    |--------------------------------------------------------------------------
    | Transport
    |--------------------------------------------------------------------------
    |
    | Events are buffered in memory and flushed after the response (or when
    | the batch is full). Failures are logged; they never break the app.
    |
    */

    'batch_size' => max(1, (int) env('METRICOA_BATCH_SIZE', 100)),

    'timeout' => max(0.1, (float) env('METRICOA_TIMEOUT', 2.0)),

    /*
    |--------------------------------------------------------------------------
    | Request paths skipped by the flush middleware
    |--------------------------------------------------------------------------
    |
    | Laravel Str::is patterns. Health checks, Horizon and similar endpoints
    | should not trigger an ingest request.
    |
    | @var list<string>
    */

    'skip_paths' => [
        'up',
        'health/*',
        'horizon/*',
        'telescope/*',
    ],

];
