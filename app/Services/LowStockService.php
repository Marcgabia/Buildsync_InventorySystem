<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LowStockAlert;
use App\Models\Product;
use App\Models\SupplierProduct;
use App\Services\Integration\Outbox;
use App\Support\NumberGenerator;

/**
 * F4 – Low-stock → PROC (A4).
 * Called by StockMovementService inside the same transaction. The stock row is
 * already locked, so concurrent sales can never create duplicate alerts.
 */
class LowStockService
{
    public function check(string $sku, string $warehouseCode, string $branchCode, int $quantity, bool $wasDecrease): void
    {
        $product = Product::where('sku', $sku)->first();
        if (! $product) {
            return;
        }

        $open = LowStockAlert::where('sku', $sku)
            ->where('warehouse_code', $warehouseCode)
            ->where('status', 'Open')
            ->first();

        // Stock is back above reorder_level → close the open alert.
        if ($quantity > $product->reorder_level) {
            if ($open) {
                $open->update(['status' => 'Closed', 'closed_at' => now()]);
            }

            return;
        }

        // After a DECREASE: at or below reorder_level and no open alert yet → new alert + purchase request in the outbox.
        if (! $wasDecrease || $open) {
            return;
        }

        $alert = LowStockAlert::create([
            'alert_number' => NumberGenerator::next('LSA'),
            'sku' => $sku,
            'warehouse_code' => $warehouseCode,
            'branch_code' => $branchCode,
            'quantity_at_alert' => $quantity,
            'reorder_level' => $product->reorder_level,
            'status' => 'Open',
        ]);

        Outbox::push('PROC', 'POST', '/purchase-requests', [
            'source_system' => 'INV',
            'reference_number' => $alert->alert_number,
            'branch_code' => $branchCode,
            'requested_by' => $this->requestedBy($branchCode),
            'needed_by' => $this->neededBy($product),
            'items' => [[
                'sku' => $sku,
                'quantity' => (int) $product->reorder_quantity,
                'reason' => 'Below reorder level',
            ]],
        ], $alert->alert_number);
    }

    /** An active employee of DEP-005 (Warehouse) in the branch, or null if none. */
    private function requestedBy(string $branchCode): ?string
    {
        return Employee::where('branch_code', $branchCode)
            ->where('department_code', 'DEP-005')
            ->where('employment_status', 'Active')
            ->orderBy('employee_no')
            ->value('employee_no');
    }

    /** Today + lead_time_days of the preferred supplier, or today + 7 days if unknown. */
    private function neededBy(Product $product): string
    {
        $query = SupplierProduct::where('sku', $product->sku)->where('is_preferred', true);
        if ($product->preferred_supplier_code) {
            $query->orderByRaw('supplier_code = ? desc', [$product->preferred_supplier_code]);
        }
        $days = $query->value('lead_time_days');

        return now()->addDays($days ?? 7)->toDateString();
    }
}
