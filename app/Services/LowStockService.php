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
 * Tinatawag ng StockMovementService sa loob ng parehong transaction
 * (naka-lock na ang stocks row, kaya walang dobleng alert kahit sabay-sabay ang benta).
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

        // Tumaas ulit sa itaas ng reorder_level → i-close ang alert.
        if ($quantity > $product->reorder_level) {
            if ($open) {
                $open->update(['status' => 'Closed', 'closed_at' => now()]);
            }

            return;
        }

        // Pagkatapos ng BAWAS: ≤ reorder_level at wala pang Open na alert → bagong alert + PR sa outbox.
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

    /** Isang Active na empleyado sa DEP-005 (Warehouse) ng branch. Kung wala, null. */
    private function requestedBy(string $branchCode): ?string
    {
        return Employee::where('branch_code', $branchCode)
            ->where('department_code', 'DEP-005')
            ->where('employment_status', 'Active')
            ->orderBy('employee_no')
            ->value('employee_no');
    }

    /** Ngayon + lead_time_days ng preferred supplier. Kung wala, ngayon + 7 araw. */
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
