<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Http;

class AuthAndScreensTest extends IntegrationTestCase
{
    private function login(string $email): string
    {
        return $this->postJson('/api/login', ['email' => $email, 'password' => 'password'])
            ->assertOk()->json('data.token');
    }

    public function test_seeded_users_can_login_with_roles(): void
    {
        $this->postJson('/api/login', ['email' => 'maria.santos@example.com', 'password' => 'password'])
            ->assertOk()->assertJsonPath('data.user.role', 'Admin');
        $this->postJson('/api/login', ['email' => 'maria.santos@example.com', 'password' => 'wrong'])
            ->assertStatus(422);
    }

    public function test_can_login_false_is_rejected_and_tokens_stop_working(): void
    {
        $token = $this->login('ramon.villanueva@example.com');
        User::where('employee_no', 'EMP-0007')->update(['can_login' => false, 'employment_status' => 'Resigned']);

        $this->postJson('/api/login', ['email' => 'ramon.villanueva@example.com', 'password' => 'password'])
            ->assertStatus(403);
        $this->withToken($token)->getJson('/api/stock')->assertStatus(401);
        $this->assertSame(0, User::where('employee_no', 'EMP-0007')->first()->tokens()->count());
    }

    public function test_sync_masterdata_disables_user_and_deletes_tokens(): void
    {
        config(['integration.enabled' => true, 'integration.systems.HR.url' => 'http://hr.test/api/integration/v1']);
        $this->login('ramon.villanueva@example.com');

        $page = fn (array $items) => Http::response(['success' => true, 'data' => [
            'items' => $items, 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => count($items)],
        ]]);
        Http::fake([
            'hr.test/api/integration/v1/branches*' => $page([]),
            'hr.test/api/integration/v1/departments*' => $page([]),
            'hr.test/api/integration/v1/employees*' => $page([[
                'employee_no' => 'EMP-0007', 'first_name' => 'Ramon', 'last_name' => 'Villanueva',
                'email' => 'ramon.villanueva@example.com', 'branch_code' => 'BR-001', 'department_code' => 'DEP-005',
                'position' => 'Inventory Clerk', 'employment_status' => 'Resigned', 'can_login' => false,
                'updated_at' => '2026-11-26T09:00:00+08:00',
            ]]),
        ]);

        $this->artisan('integration:sync-masterdata', ['--only' => 'HR'])->assertSuccessful();

        $user = User::where('employee_no', 'EMP-0007')->first();
        $this->assertFalse($user->can_login);
        $this->assertSame('Resigned', $user->employment_status);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_clerk_cannot_edit_products_or_open_integrations(): void
    {
        $token = $this->login('ramon.villanueva@example.com');

        $this->withToken($token)->putJson('/api/products/SKU-0001', [])->assertStatus(403);
        $this->withToken($token)->getJson('/api/integrations/outbox')->assertStatus(403);
        $this->withToken($token)->getJson('/api/stock?sku=SKU-0001')->assertOk();
    }

    public function test_adjustment_and_transfer_use_movement_service(): void
    {
        $token = $this->login('jose.reyes@example.com');

        $this->withToken($token)->postJson('/api/adjustments', [
            'warehouse_code' => 'WH-001', 'direction' => 'OUT', 'items' => [['sku' => 'SKU-0003', 'quantity' => 5]],
        ])->assertStatus(201);
        $this->assertSame(95, $this->qty('SKU-0003'));

        $this->withToken($token)->postJson('/api/transfers', [
            'from_warehouse_code' => 'WH-001', 'to_warehouse_code' => 'WH-002', 'items' => [['sku' => 'SKU-0003', 'quantity' => 10]],
        ])->assertStatus(201);
        $this->assertSame(85, $this->qty('SKU-0003'));
        $this->assertSame(60, $this->qty('SKU-0003', 'WH-002'));

        // Insufficient stock: neither warehouse changes.
        $this->withToken($token)->postJson('/api/transfers', [
            'from_warehouse_code' => 'WH-001', 'to_warehouse_code' => 'WH-002', 'items' => [['sku' => 'SKU-0003', 'quantity' => 999]],
        ])->assertStatus(422);
        $this->assertSame(85, $this->qty('SKU-0003'));
        $this->assertSame(60, $this->qty('SKU-0003', 'WH-002'));
    }
}
