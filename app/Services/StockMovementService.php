<?php

namespace App\Services;

use App\Exceptions\StockMovementException;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockMovementItem;
use App\Models\Warehouse;
use App\Support\NumberGenerator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * ANG PUSO NG INV (A4).
 * Iisang daan para sa LAHAT ng pagbabago ng stock: API (CRM/PROC) at sariling screens.
 * Bawat pagbabago ng stocks.quantity ay may stock_movements row, sa iisang transaction.
 */
class StockMovementService
{
    public function __construct(private LowStockService $lowStock)
    {
    }

    /**
     * @param  array{movement_type:string, source_system:string, reference_number:string,
     *               branch_code?:?string, warehouse_code?:?string, performed_by?:?string,
     *               remarks?:?string, items:array<int, array{sku:string, quantity:int}>}  $data
     * @return array{movement: StockMovement, created: bool}  created=false kapag inulit (idempotent)
     *
     * @throws StockMovementException (422)
     */
    public function post(array $data): array
    {
        // Kapag natanggap na dati ang parehong source_system + reference_number: ibalik lang (walang doble).
        if ($existing = $this->findExisting($data)) {
            return ['movement' => $existing, 'created' => false];
        }

        try {
            $movement = DB::transaction(fn () => $this->postInTransaction($data));
        } catch (UniqueConstraintViolationException $e) {
            // Sabay na dumating ang parehong request: ang nauna ang nanalo, ibalik iyon.
            if ($existing = $this->findExisting($data)) {
                return ['movement' => $existing, 'created' => false];
            }
            throw $e;
        }

        return ['movement' => $movement, 'created' => true];
    }

    private function findExisting(array $data): ?StockMovement
    {
        return StockMovement::where('source_system', $data['source_system'])
            ->where('reference_number', $data['reference_number'])
            ->first();
    }

    private function postInTransaction(array $data): StockMovement
    {
        $type = $data['movement_type'];
        $source = $data['source_system'];
        $items = array_values($data['items'] ?? []);

        // 0. Bagay ba ang movement_type sa source_system? (hal. bawal ang PURCHASE_IN galing CRM)
        if (! in_array($type, StockMovement::TYPES_BY_SOURCE[$source] ?? [], true)) {
            throw new StockMovementException('Invalid movement type for source system', [
                'movement_type' => ["{$type} is not allowed for source_system {$source}"],
            ]);
        }
        if ($items === []) {
            throw new StockMovementException('Validation failed', ['items' => ['At least one item is required']]);
        }

        // 1. Alamin ang warehouse. Kapag null, ang default warehouse ng branch_code.
        [$branchCode, $warehouse] = $this->resolveWarehouse($data['branch_code'] ?? null, $data['warehouse_code'] ?? null);
        $wh = $warehouse->warehouse_code;

        // Kilala ba ang lahat ng SKU?
        $skus = array_values(array_unique(array_column($items, 'sku')));
        $known = Product::whereIn('sku', $skus)->pluck('sku')->all();
        $errors = [];
        foreach ($items as $i => $item) {
            if (! in_array($item['sku'], $known, true)) {
                $errors["items.{$i}.sku"] = ["Unknown sku {$item['sku']}"];
            }
        }
        if ($errors) {
            throw new StockMovementException('Unknown sku', $errors);
        }

        // 2. I-lock ang stocks rows (lockForUpdate). Naka-sort para hindi mag-deadlock.
        sort($skus);
        $stocks = [];
        foreach ($skus as $sku) {
            Stock::query()->insertOrIgnore([
                'sku' => $sku, 'warehouse_code' => $wh, 'quantity' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $stocks[$sku] = Stock::where('sku', $sku)->where('warehouse_code', $wh)->lockForUpdate()->first();
        }

        // 3. Kalkulahin. Para sa *_OUT: kapag kulang kahit ISA, walang babaguhin (all-or-nothing).
        $isOut = StockMovement::isOut($type);
        $running = array_map(fn (Stock $s) => $s->quantity, $stocks);
        $lines = [];
        foreach ($items as $i => $item) {
            $before = $running[$item['sku']];
            $qty = (int) $item['quantity'];
            if ($isOut && $qty > $before) {
                $errors["items.{$i}.quantity"] = ["Only {$before} left for {$item['sku']} in {$wh}"];

                continue;
            }
            $after = $isOut ? $before - $qty : $before + $qty;
            $running[$item['sku']] = $after;
            $lines[] = ['sku' => $item['sku'], 'quantity' => $qty, 'quantity_before' => $before, 'quantity_after' => $after];
        }
        if ($errors) {
            throw new StockMovementException('Insufficient stock', $errors);
        }

        // 4. Isulat: stocks + stock_movements + stock_movement_items.
        $movement = StockMovement::create([
            'movement_number' => NumberGenerator::next('SM'),
            'movement_type' => $type,
            'source_system' => $source,
            'reference_number' => $data['reference_number'],
            'branch_code' => $branchCode,
            'warehouse_code' => $wh,
            'performed_by' => $data['performed_by'] ?? null,
            'remarks' => $data['remarks'] ?? null,
            'status' => 'posted',
        ]);
        foreach ($lines as $line) {
            StockMovementItem::create($line + ['stock_movement_id' => $movement->id]);
        }
        foreach ($stocks as $sku => $stock) {
            $stock->update(['quantity' => $running[$sku]]);
        }

        // 5. Low-stock check (F4), sa PAREHONG transaction.
        foreach ($stocks as $sku => $stock) {
            $this->lowStock->check($sku, $wh, $branchCode, $running[$sku], $isOut);
        }

        return $movement->load('items');
    }

    /** @return array{0:string, 1:Warehouse} */
    private function resolveWarehouse(?string $branchCode, ?string $warehouseCode): array
    {
        if ($warehouseCode) {
            $warehouse = Warehouse::where('warehouse_code', $warehouseCode)->first();
            if (! $warehouse) {
                throw new StockMovementException('Unknown warehouse_code', ['warehouse_code' => ["Unknown warehouse_code {$warehouseCode}"]]);
            }
            $branchCode ??= $warehouse->branch_code;
            if ($warehouse->branch_code !== $branchCode) {
                throw new StockMovementException('Validation failed', [
                    'warehouse_code' => ["{$warehouseCode} does not belong to {$branchCode}"],
                ]);
            }
        }

        if (! $branchCode || ! Branch::where('branch_code', $branchCode)->exists()) {
            throw new StockMovementException('Unknown branch_code', ['branch_code' => ['Unknown branch_code '.($branchCode ?? 'null')]]);
        }

        if (! $warehouseCode) {
            $warehouse = Warehouse::defaultFor($branchCode);
            if (! $warehouse) {
                throw new StockMovementException('No default warehouse', ['warehouse_code' => ["No default warehouse for {$branchCode}"]]);
            }
        }

        return [$branchCode, $warehouse];
    }
}
