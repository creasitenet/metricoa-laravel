<?php

declare(strict_types=1);

namespace Metricoa\Laravel\Facades;

use Metricoa\Laravel\MetricoaManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static void track(string $event, array $properties = [], ?string $userId = null, ?string $anonymousId = null, ?string $sessionId = null, ?string $channel = null, ?string $level = null, ?string $message = null, ?array $tags = null, ?bool $notify = null, ?\DateTimeInterface $timestamp = null)
 * @method static void flush()
 * @method static int pendingCount()
 * @method static bool isEnabled()
 *
 * @see MetricoaManager
 */
final class Metricoa extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return MetricoaManager::class;
    }
}
