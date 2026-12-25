<?php

declare(strict_types=1);

namespace Metricoa\Laravel\Tests;

use Metricoa\Laravel\MetricoaServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [MetricoaServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('metricoa-sdk.enabled', true);
        $app['config']->set('metricoa-sdk.ingest_url', 'https://ingest.test');
        $app['config']->set('metricoa-sdk.key', 'pk_test');
        $app['config']->set('metricoa-sdk.timeout', 2.0);
        $app['config']->set('metricoa-sdk.batch_size', 100);
    }
}
