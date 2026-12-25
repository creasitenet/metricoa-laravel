<?php

declare(strict_types=1);

namespace Metricoa\Laravel\Client;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * HTTP transport for the Metricoa batch endpoint.
 *
 * One short attempt per flush: a slow or down collector must never delay the
 * host application. The caller restores the buffer on failure.
 */
final class MetricoaClient
{
    public function __construct(
        private readonly string $ingestUrl,
        private readonly string $key,
        private readonly float $timeoutSeconds,
    ) {}

    /**
     * @param  list<array<string, mixed>>  $events
     * @return bool true when the batch was accepted (or when the client is a no-op)
     */
    public function send(array $events): bool
    {
        if ($events === []) {
            return true;
        }

        // Missing configuration is a deliberate no-op: local and test
        // environments should not need a live collector.
        if ($this->ingestUrl === '' || $this->key === '') {
            return true;
        }

        try {
            $response = Http::timeout($this->timeoutSeconds)
                ->withToken($this->key)
                ->acceptJson()
                ->asJson()
                ->post($this->ingestUrl.'/v1/batch', ['events' => $events]);

            if ($response->successful()) {
                return true;
            }

            // Never log the response body: it can echo event properties.
            Log::warning('metricoa.ingest_failed', [
                'status' => $response->status(),
                'events' => count($events),
            ]);

            return false;
        } catch (\Throwable $e) {
            Log::warning('metricoa.ingest_error', [
                'message' => $e->getMessage(),
                'events' => count($events),
            ]);

            return false;
        }
    }
}
