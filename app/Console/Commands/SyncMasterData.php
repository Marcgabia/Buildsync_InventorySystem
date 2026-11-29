<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\User;
use App\Services\Integration\IntegrationClient;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * php artisan integration:sync-masterdata  (A6 / B7) – Yugto 2.
 * Kinukuha ang mga KOPYA mula sa may-ari gamit ang updated_since (lahat ng page):
 *   HR:   /employees, /branches, /departments
 *   PROC: /suppliers, /supplier-products
 */
class SyncMasterData extends Command
{
    protected $signature = 'integration:sync-masterdata {--only= : HR o PROC lang}';

    protected $description = 'I-sync ang mga kopya (employees, branches, departments, suppliers, supplier products)';

    public function handle(IntegrationClient $client): int
    {
        if (! config('integration.enabled')) {
            $this->info('INTEGRATION_ENABLED=false: hindi muna magsi-sync (Yugto 2 pa ito).');

            return self::SUCCESS;
        }

        $only = strtoupper((string) $this->option('only'));

        if ($only === '' || $only === 'HR') {
            $this->safely('HR', fn () => $this->syncHr($client));
        }
        if ($only === '' || $only === 'PROC') {
            $this->safely('PROC', fn () => $this->syncProc($client));
        }

        return self::SUCCESS;
    }

    private function safely(string $system, callable $fn): void
    {
        if (! config("integration.systems.{$system}.url")) {
            $this->warn("Laktaw {$system}: walang {$system}_API_URL");

            return;
        }
        try {
            $fn();
        } catch (\Throwable $e) {
            // Kapag down ang isang system, tuloy pa rin ang iba (B5).
            $this->error("{$system} sync failed: {$e->getMessage()}");
            report($e);
        }
    }

    private function syncHr(IntegrationClient $client): void
    {
        $n = $this->pull($client, 'HR', '/branches', Branch::class, ['branch_code'],
            fn ($r) => ['name' => $r['name'], 'city' => $r['city'] ?? null, 'status' => $r['status'] ?? 'Active']);
        $this->info("HR branches: {$n}");

        $n = $this->pull($client, 'HR', '/departments', Department::class, ['department_code'],
            fn ($r) => ['name' => $r['name'], 'status' => $r['status'] ?? 'Active']);
        $this->info("HR departments: {$n}");

        $n = $this->pull($client, 'HR', '/employees', Employee::class, ['employee_no'], fn ($r) => [
            'first_name' => $r['first_name'],
            'last_name' => $r['last_name'],
            'email' => $r['email'] ?? null,
            'branch_code' => $r['branch_code'] ?? null,
            'department_code' => $r['department_code'] ?? null,
            'position' => $r['position'] ?? null,
            'employment_status' => $r['employment_status'] ?? 'Active',
            'can_login' => (bool) ($r['can_login'] ?? Employee::canLoginFor($r['employment_status'] ?? null)),
        ], function (Employee $emp) {
            // I-update ang user na may parehong employee_no. Hindi gumagawa ng bagong user nang awtomatiko.
            $user = User::where('employee_no', $emp->employee_no)->first();
            if ($user) {
                $user->update(['employment_status' => $emp->employment_status, 'can_login' => $emp->can_login]);
                if (! $emp->can_login) {
                    $user->tokens()->delete(); // F1: burahin ang Sanctum tokens
                }
            }
        });
        $this->info("HR employees: {$n}");
    }

    private function syncProc(IntegrationClient $client): void
    {
        $n = $this->pull($client, 'PROC', '/suppliers', Supplier::class, ['supplier_code'], fn ($r) => [
            'name' => $r['name'],
            'contact_person' => $r['contact_person'] ?? null,
            'email' => $r['email'] ?? null,
            'phone' => $r['phone'] ?? null,
            'status' => $r['status'] ?? 'Active',
        ]);
        $this->info("PROC suppliers: {$n}");

        $n = $this->pull($client, 'PROC', '/supplier-products', SupplierProduct::class, ['supplier_code', 'sku'], fn ($r) => [
            'unit_cost' => $r['unit_cost'] ?? 0,
            'lead_time_days' => $r['lead_time_days'] ?? null,
            'is_preferred' => (bool) ($r['is_preferred'] ?? false),
        ]);
        $this->info("PROC supplier products: {$n}");

        // products.preferred_supplier_code ← is_preferred = true (ang tanging field ng products na galing sa iba).
        foreach (Product::all() as $product) {
            $preferred = SupplierProduct::where('sku', $product->sku)->where('is_preferred', true)->orderBy('supplier_code')->value('supplier_code');
            if ($product->preferred_supplier_code !== $preferred) {
                $product->update(['preferred_supplier_code' => $preferred]);
            }
        }
    }

    /**
     * Kinukuha ang lahat ng page mula sa updated_since (= pinakabagong source_updated_at na hawak na),
     * at nag-u-upsert gamit ang code.
     *
     * @param  class-string<Model>  $model
     */
    private function pull(IntegrationClient $client, string $system, string $endpoint, string $model, array $keys, callable $map, ?callable $after = null): int
    {
        $since = $model::max('source_updated_at');
        $query = $since ? ['updated_since' => Carbon::parse($since, config('app.timezone'))->toIso8601String()] : [];

        $items = $client->getAll($system, $endpoint, $query);
        foreach ($items as $r) {
            $record = $model::updateOrCreate(
                array_intersect_key($r, array_flip($keys)),
                $map($r) + ['source_updated_at' => isset($r['updated_at']) ? Carbon::parse($r['updated_at'])->setTimezone(config('app.timezone')) : now()]
            );
            if ($after) {
                $after($record);
            }
        }

        return count($items);
    }
}
