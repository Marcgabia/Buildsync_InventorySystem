<?php

namespace App\Services\Integration;

use App\Models\IntegrationOutbox;

/**
 * Outbox (B7): only queues a row in integration_outbox; it does NOT send anything.
 * The ProcessOutbox command delivers it later (when INTEGRATION_ENABLED=true).
 * (target_system, endpoint, reference_number) is unique, so repeated pushes never duplicate.
 */
class Outbox
{
    public static function push(string $targetSystem, string $method, string $endpoint, array $payload, string $referenceNumber): IntegrationOutbox
    {
        return IntegrationOutbox::firstOrCreate(
            [
                'target_system' => $targetSystem,
                'endpoint' => $endpoint,
                'reference_number' => $referenceNumber,
            ],
            [
                'method' => strtoupper($method),
                'payload' => $payload,
                'status' => 'pending',
                'attempts' => 0,
            ]
        );
    }
}
