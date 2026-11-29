<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\IntegrationResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    /** Stock bawat SKU, bawat warehouse. Filter: sku, warehouse_code, branch_code, low_only=1 */
    public function index(Request $request)
    {
        $q = DB::table('stocks')
            ->join('products', 'products.sku', '=', 'stocks.sku')
            ->join('warehouses', 'warehouses.warehouse_code', '=', 'stocks.warehouse_code')
            ->select(
                'stocks.sku', 'products.name', 'products.unit', 'products.reorder_level',
                'stocks.warehouse_code', 'warehouses.branch_code', 'stocks.quantity', 'stocks.updated_at'
            )
            ->orderBy('stocks.sku')->orderBy('stocks.warehouse_code');

        foreach (['sku' => 'stocks.sku', 'warehouse_code' => 'stocks.warehouse_code', 'branch_code' => 'warehouses.branch_code'] as $param => $col) {
            if ($v = $request->query($param)) {
                $q->where($col, $v);
            }
        }
        if ($request->boolean('low_only')) {
            $q->whereColumn('stocks.quantity', '<=', 'products.reorder_level');
        }

        return IntegrationResponse::ok($q->get()->map(fn ($r) => [
            'sku' => $r->sku,
            'name' => $r->name,
            'unit' => $r->unit,
            'warehouse_code' => $r->warehouse_code,
            'branch_code' => $r->branch_code,
            'quantity' => (int) $r->quantity,
            'reorder_level' => (int) $r->reorder_level,
            'is_low' => (int) $r->quantity <= (int) $r->reorder_level,
            'updated_at' => IntegrationResponse::date($r->updated_at),
        ]));
    }
}
