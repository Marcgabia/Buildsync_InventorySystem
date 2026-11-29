<?php

namespace App\Services\Integration;

use App\Models\IntegrationOutbox;

/**
 * Outbox (B7): naglalagay lang ng row sa integration_outbox. HINDI pa nagpapadala.
 * Ang ProcessOutbox command ang magpapadala mamaya (kapag INTEGRATION_ENABLED=true).
 * Dahil unique ang (target_system, endpoint, reference_number), walang doble kahit tawagin ulit.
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
