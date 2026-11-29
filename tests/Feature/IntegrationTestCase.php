<?php

namespace Tests\Feature;

use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Base class for feature tests: seeds the shared sample data and sets an API key. */
abstract class IntegrationTestCase extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = MasterDataSeeder::class;

    protected const KEY = 'test-key-123';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'integration.api_key' => self::KEY,
            'integration.enabled' => false,
            'integration.systems.PROC.url' => 'http://proc.test/api/integration/v1',
            'integration.systems.PROC.key' => 'proc-key',
        ]);
    }

    protected function api(): static
    {
        return $this->withHeaders(['X-API-KEY' => self::KEY, 'Accept' => 'application/json']);
    }

    protected function movement(array $overrides = []): array
    {
        return array_replace([
            'movement_type' => 'SALE_OUT',
            'source_system' => 'CRM',
            'reference_number' => 'TXN-20261126-000045',
            'branch_code' => 'BR-001',
            'warehouse_code' => null,
            'performed_by' => 'EMP-0003',
            'items' => [['sku' => 'SKU-0001', 'quantity' => 2]],
            'remarks' => 'Sale',
        ], $overrides);
    }

    protected function qty(string $sku, string $wh = 'WH-001'): int
    {
        return (int) \App\Models\Stock::where('sku', $sku)->where('warehouse_code', $wh)->value('quantity');
    }
}
