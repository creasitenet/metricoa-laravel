<?php

declare(strict_types=1);

namespace Metricoa\Laravel\Http\Middleware;

use Closure;
use Metricoa\Laravel\MetricoaManager;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Flushes buffered events after the response has been sent.
 *
 * This keeps ingest off the request's critical path. Paths such as health
 * checks and Horizon are skipped by config.
 */
final class FlushEvents
{
    public function __construct(private readonly MetricoaManager $tracker) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($this->shouldSkip($request)) {
            return;
        }

        $this->tracker->flush();
    }

    private function shouldSkip(Request $request): bool
    {
        $path = $request->path();

        /** @var list<string> $patterns */
        $patterns = config('metricoa-sdk.skip_paths', []);

        foreach ($patterns as $pattern) {
            if (Str::is($pattern, $path)) {
                return true;
            }
        }

        return false;
    }
}
