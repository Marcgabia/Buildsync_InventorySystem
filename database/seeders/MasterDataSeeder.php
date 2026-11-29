<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockMovementService;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Reads database/seeders/data/*.csv (shared sample data) and upserts by business code.
 * Safe to re-run: upserts by code, and opening balances use OPEN-<sku>-<warehouse_code> as reference.
 *
 *   php artisan db:seed --class=MasterDataSeeder
 */
class MasterDataSeeder extends Seeder
{
    /** Local user accounts (A3). Default password: "password". */
    private const USERS = [
        'EMP-0001' => 'Admin',
        'EMP-0002' => 'Manager',
        'EMP-0007' => 'Inventory Clerk',
    ];

    public function run(StockMovementService $movements): void
    {
        // Read-only copies owned by HR
        foreach ($this->csv('branches') as $r) {
            Branch::updateOrCreate(['branch_code' => $r['branch_code']], [
                'name' => $r['name'], 'city' => $r['city'], 'status' => $r['status'],
            ]);
        }
        foreach ($this->csv('departments') as $r) {
            Department::updateOrCreate(['department_code' => $r['department_code']], [
                'name' => $r['name'], 'status' => $r['status'],
            ]);
        }
        foreach ($this->csv('employees') as $r) {
            Employee::updateOrCreate(['employee_no' => $r['employee_no']], [
                'first_name' => $r['first_name'],
                'last_name' => $r['last_name'],
                'email' => $r['email'],
                'branch_code' => $r['branch_code'],
                'department_code' => $r['department_code'],
                'position' => $r['position'],
                'employment_status' => $r['employment_status'],
                'can_login' => Employee::canLoginFor($r['employment_status']),
            ]);
        }

        // Read-only copies owned by PROC
        foreach ($this->csv('suppliers') as $r) {
            Supplier::updateOrCreate(['supplier_code' => $r['supplier_code']], [
                'name' => $r['name'], 'contact_person' => $r['contact_person'],
                'email' => $r['email'], 'phone' => $r['phone'], 'status' => $r['status'],
            ]);
        }
        foreach ($this->csv('supplier_products') as $r) {
            SupplierProduct::updateOrCreate(['supplier_code' => $r['supplier_code'], 'sku' => $r['sku']], [
                'unit_cost' => $r['unit_cost'],
                'lead_time_days' => (int) $r['lead_time_days'],
                'is_preferred' => $r['is_preferred'] === '1',
            ]);
        }

        // Data owned by INV
        foreach ($this->csv('warehouses') as $r) {
            Warehouse::updateOrCreate(['warehouse_code' => $r['warehouse_code']], [
                'name' => $r['name'], 'branch_code' => $r['branch_code'],
                'is_default' => $r['is_default'] === '1', 'status' => $r['status'],
            ]);
        }
        foreach ($this->csv('products') as $r) {
            Product::updateOrCreate(['sku' => $r['sku']], [
                'name' => $r['name'],
                'category' => $r['category'],
                'unit' => $r['unit'],
                'price' => $r['price'],
                'cost' => $r['cost'],
                'reorder_level' => (int) $r['reorder_level'],
                'reorder_quantity' => (int) $r['reorder_quantity'],
                'preferred_supplier_code' => $r['preferred_supplier_code'] ?: null,
                'status' => 'Active',
            ]);
        }

        // initial_stock.csv → OPENING_BALANCE movements (posted through the service, never a direct stock edit).
        $posted = 0;
        foreach ($this->csv('initial_stock') as $r) {
            $result = $movements->post([
                'movement_type' => 'OPENING_BALANCE',
                'source_system' => 'INV',
                'reference_number' => "OPEN-{$r['sku']}-{$r['warehouse_code']}",
                'warehouse_code' => $r['warehouse_code'],
                'remarks' => 'Opening balance (initial_stock.csv)',
                'items' => [['sku' => $r['sku'], 'quantity' => (int) $r['quantity']]],
            ]);
            $posted += $result['created'] ? 1 : 0;
        }

        // User accounts (local)
        foreach (self::USERS as $employeeNo => $role) {
            $emp = Employee::where('employee_no', $employeeNo)->firstOrFail();
            $user = User::firstOrNew(['employee_no' => $employeeNo]);
            $user->fill([
                'name' => "{$emp->first_name} {$emp->last_name}",
                'email' => $emp->email,
                'role' => $role,
                'employment_status' => $emp->employment_status,
                'can_login' => $emp->can_login,
            ]);
            if (! $user->exists) {
                $user->password = 'password';
            }
            $user->save();
        }

        $this->command?->info("MasterDataSeeder done. New OPENING_BALANCE movements: {$posted}");
    }

    /** @return array<int, array<string, string>> */
    private function csv(string $name): array
    {
        $path = database_path("seeders/data/{$name}.csv");
        if (! is_file($path)) {
            throw new RuntimeException("CSV file not found: {$path}");
        }

        $handle = fopen($path, 'r');
        $header = array_map(fn ($h) => trim($h, " \t\n\r\0\x0B\xEF\xBB\xBF"), fgetcsv($handle, escape: '\\'));
        $rows = [];
        while (($line = fgetcsv($handle, escape: '\\')) !== false) {
            if ($line === [null] || $line === []) {
                continue;
            }
            $rows[] = array_combine($header, array_pad(array_map('trim', $line), count($header), ''));
        }
        fclose($handle);

        return $rows;
    }
}
