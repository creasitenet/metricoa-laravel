<?php

declare(strict_types=1);

namespace Metricoa\Laravel;

use DateTimeInterface;
use Metricoa\Laravel\Client\MetricoaClient;
use Metricoa\Laravel\Payload\EventPayloadFactory;
use Illuminate\Support\Facades\Log;

/**
 * Buffers product events and flushes them in batches.
 *
 * The manager is intentionally tiny: no queue dependency, no global state
 * beyond the request buffer. Laravel's terminate middleware flushes it after
 * the response has been sent.
 */
final class MetricoaManager
{
    /** @var list<array<string, mixed>> */
    private array $buffer = [];

    public function __construct(
        private readonly MetricoaClient $client,
        private readonly EventPayloadFactory $payloads,
        private readonly bool $enabled,
        private readonly int $batchSize,
        private readonly int $maxBuffer = 1000,
    ) {}

    /**
     * Track one product event.
     *
     * Named arguments are the intended API:
     *
     *   Metricoa::track('order.paid', ['amount' => 99], userId: $user->id);
     *
     * @param  array<string, mixed>  $properties
     * @param  array<string, string>|null  $tags
     */
    public function track(
        string $event,
        array $properties = [],
        ?string $userId = null,
        ?string $anonymousId = null,
        ?string $sessionId = null,
        ?string $channel = null,
        ?string $level = null,
        ?string $message = null,
        ?array $tags = null,
        ?bool $notify = null,
        ?DateTimeInterface $timestamp = null,
    ): void {
        if (! $this->enabled) {
            return;
        }

        $event = trim($event);
        if ($event === '') {
            return;
        }

        $this->buffer[] = $this->payloads->build(
            event: $event,
            properties: $properties,
            userId: $userId ?? $this->currentUserId(),
            anonymousId: $anonymousId,
            sessionId: $sessionId,
            channel: $channel,
            level: $level,
            message: $message,
            tags: $tags,
            notify: $notify,
            timestamp: $timestamp,
        );

        if (count($this->buffer) >= $this->batchSize) {
            $this->flush();
        }
    }

    public function flush(): void
    {
        if (! $this->enabled || $this->buffer === []) {
            return;
        }

        $batch = $this->buffer;
        $this->buffer = [];

        if ($this->client->send($batch)) {
            return;
        }

        // Keep a bounded retry buffer: an outage must not grow memory forever.
        $restored = array_merge($batch, $this->buffer);
        if (count($restored) > $this->maxBuffer) {
            $dropped = count($restored) - $this->maxBuffer;
            $restored = array_slice($restored, -$this->maxBuffer);

            Log::warning('metricoa.buffer_overflow', [
                'dropped' => $dropped,
                'kept' => $this->maxBuffer,
            ]);
        }

        $this->buffer = $restored;
    }

    public function pendingCount(): int
    {
        return count($this->buffer);
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    private function currentUserId(): ?string
    {
        if (! app()->bound('auth')) {
            return null;
        }

        $user = app('auth')->user();
        if ($user === null) {
            return null;
        }

        $id = $user->getAuthIdentifier();

        return $id !== null ? (string) $id : null;
    }
}
