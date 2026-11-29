<?php

namespace Tests\Feature;

use App\Models\IntegrationOutbox;
use App\Models\LowStockAlert;

class LowStockTest extends IntegrationTestCase
{
    private function sell(string $ref, int $qty): void
    {
        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement([
            'reference_number' => $ref,
            'items' => [['sku' => 'SKU-0001', 'quantity' => $qty]],
        ]))->assertStatus(201);
    }

    public function test_one_alert_and_one_outbox_row_even_if_stock_drops_many_times(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 23)->setTime(10, 0));

        $this->sell('TXN-1', 90); // 100 → 10 (≤ reorder_level 10)
        $this->sell('TXN-2', 3);  // 10 → 7
        $this->sell('TXN-3', 2);  // 7 → 5

        $this->assertSame(1, LowStockAlert::count());
        $this->assertSame(1, IntegrationOutbox::count());

        $alert = LowStockAlert::first();
        $this->assertSame('Open', $alert->status);
        $this->assertSame(10, $alert->quantity_at_alert);

        $row = IntegrationOutbox::first();
        $this->assertSame(['PROC', 'POST', '/purchase-requests', 'pending'], [$row->target_system, $row->method, $row->endpoint, $row->status]);
        $this->assertSame([
            'source_system' => 'INV',
            'reference_number' => $alert->alert_number,
            'branch_code' => 'BR-001',
            'requested_by' => 'EMP-0007',        // Active employee in DEP-005 of BR-001
            'needed_by' => '2026-11-26',         // today + 3 days (lead time of SUP-0001)
            'items' => [['sku' => 'SKU-0001', 'quantity' => 50, 'reason' => 'Below reorder level']],
        ], $row->payload);
        $this->assertMatchesRegularExpression('/^LSA-20261123-0001$/', $alert->alert_number);
    }

    public function test_alert_closes_after_purchase_in_and_new_alert_next_time(): void
    {
        $this->sell('TXN-1', 91); // → 9

        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement([
            'movement_type' => 'PURCHASE_IN',
            'source_system' => 'PROC',
            'reference_number' => 'GRN-20261126-0001',
            'items' => [['sku' => 'SKU-0001', 'quantity' => 20]],
        ]))->assertStatus(201); // → 29

        $this->assertSame(29, $this->qty('SKU-0001'));
        $this->assertSame('Closed', LowStockAlert::first()->status);
        $this->assertNotNull(LowStockAlert::first()->closed_at);

        $this->sell('TXN-2', 20); // → 9 ulit: bagong alert
        $this->assertSame(2, LowStockAlert::count());
        $this->assertSame(1, LowStockAlert::where('status', 'Open')->count());
        $this->assertSame(2, IntegrationOutbox::count());
    }

    public function test_outbox_stays_pending_when_integration_disabled(): void
    {
        $this->sell('TXN-1', 95);
        $this->artisan('integration:process-outbox')->assertSuccessful();
        $this->assertSame('pending', IntegrationOutbox::first()->status);
    }
}
