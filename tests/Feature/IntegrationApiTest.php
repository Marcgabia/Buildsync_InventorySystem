<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;

class IntegrationApiTest extends IntegrationTestCase
{
    public function test_health_has_no_key_and_returns_inv(): void
    {
        $this->getJson('/api/integration/v1/health')
            ->assertOk()
            ->assertJson(['success' => true, 'system' => 'INV', 'version' => 'v1'])
            ->assertJsonStructure(['time']);
    }

    public function test_missing_or_wrong_api_key_is_401(): void
    {
        $this->getJson('/api/integration/v1/products')->assertStatus(401)->assertJson(['success' => false]);
        $this->withHeaders(['X-API-KEY' => 'wrong'])->getJson('/api/integration/v1/products')->assertStatus(401);
        $this->postJson('/api/integration/v1/stock-movements', $this->movement())->assertStatus(401);
    }

    public function test_sale_out_reduces_stock(): void
    {
        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement())
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'posted');

        $this->assertSame(98, $this->qty('SKU-0001'));
        $item = StockMovement::where('reference_number', 'TXN-20261126-000045')->first()->items->first();
        $this->assertSame([100, 98], [$item->quantity_before, $item->quantity_after]);
    }

    public function test_insufficient_stock_is_422_and_nothing_changes(): void
    {
        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement([
            'items' => [['sku' => 'SKU-0001', 'quantity' => 2], ['sku' => 'SKU-0002', 'quantity' => 101]],
        ]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Insufficient stock')
            ->assertJsonPath('errors', ['items.1.quantity' => ['Only 100 left for SKU-0002 in WH-001']]);

        // All-or-nothing: SKU-0001 was not reduced either.
        $this->assertSame(100, $this->qty('SKU-0001'));
        $this->assertSame(100, $this->qty('SKU-0002'));
        $this->assertDatabaseMissing('stock_movements', ['reference_number' => 'TXN-20261126-000045']);
    }

    public function test_repeat_is_200_without_duplicate(): void
    {
        $first = $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement())->assertStatus(201);
        $second = $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement())->assertStatus(200);

        $this->assertSame($first->json('data.movement_number'), $second->json('data.movement_number'));
        $this->assertSame(1, StockMovement::where('reference_number', 'TXN-20261126-000045')->count());
        $this->assertSame(98, $this->qty('SKU-0001'));
    }

    public function test_null_warehouse_uses_branch_default(): void
    {
        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement([
            'branch_code' => 'BR-002',
            'warehouse_code' => null,
        ]))->assertStatus(201);

        $this->assertSame(48, $this->qty('SKU-0001', 'WH-002'));
        $this->assertDatabaseHas('stock_movements', ['reference_number' => 'TXN-20261126-000045', 'warehouse_code' => 'WH-002']);
    }

    public function test_wrong_movement_type_for_source_is_422(): void
    {
        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement([
            'movement_type' => 'PURCHASE_IN', 'source_system' => 'CRM',
        ]))->assertStatus(422)->assertJsonStructure(['errors' => ['movement_type']]);

        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement([
            'movement_type' => 'SALE_OUT', 'source_system' => 'PROC',
        ]))->assertStatus(422);
    }

    public function test_unknown_codes_and_bad_quantity_are_422(): void
    {
        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement(['items' => [['sku' => 'SKU-9999', 'quantity' => 1]]]))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['items.0.sku']]);
        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement(['branch_code' => 'BR-999']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['branch_code']]);
        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement(['warehouse_code' => 'WH-999']))
            ->assertStatus(422)->assertJsonStructure(['errors' => ['warehouse_code']]);
        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement(['items' => [['sku' => 'SKU-0001', 'quantity' => 0]]]))
            ->assertStatus(422);
        $this->api()->postJson('/api/integration/v1/stock-movements', $this->movement(['items' => [['sku' => 'SKU-0001', 'quantity' => 1.5]]]))
            ->assertStatus(422);
    }

    public function test_get_products_list_format_and_updated_since(): void
    {
        $res = $this->api()->getJson('/api/integration/v1/products?per_page=5')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.meta.total', 15)
            ->assertJsonPath('data.meta.last_page', 3)
            ->assertJsonCount(5, 'data.items')
            ->assertJsonStructure(['data' => ['items' => [[
                'sku', 'name', 'category', 'unit', 'price', 'cost', 'reorder_level',
                'reorder_quantity', 'preferred_supplier_code', 'status', 'updated_at',
            ]], 'meta' => ['current_page', 'last_page', 'total']]]);

        $first = $res->json('data.items.0');
        $this->assertSame('320.00', $first['price']);
        $this->assertStringEndsWith('+08:00', $first['updated_at']);

        // updated_since: only one product changed after the cutoff.
        $this->travel(1)->hours();
        $cutoff = now()->toIso8601String();
        $this->travel(1)->minutes();
        Product::where('sku', 'SKU-0007')->first()->update(['name' => 'Orange Juice 1L (new)']);

        $this->api()->getJson('/api/integration/v1/products?updated_since='.urlencode($cutoff))
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.items.0.sku', 'SKU-0007');
    }

    public function test_get_stock_and_warehouses(): void
    {
        $this->api()->getJson('/api/integration/v1/stock?sku=SKU-0001&branch_code=BR-001')
            ->assertOk()
            ->assertJsonPath('data.items.0', fn ($i) => $i['sku'] === 'SKU-0001' && $i['warehouse_code'] === 'WH-001'
                && $i['branch_code'] === 'BR-001' && $i['quantity'] === 100);

        $this->api()->getJson('/api/integration/v1/warehouses')
            ->assertOk()
            ->assertJsonPath('data.meta.total', 3)
            ->assertJsonPath('data.items.0.is_default', true);
    }
}
