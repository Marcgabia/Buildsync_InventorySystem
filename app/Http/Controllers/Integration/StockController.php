<?php

namespace App\Http\Controllers\Integration;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Integration\Concerns\ListsWithUpdatedSince;
use App\Support\IntegrationResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    use ListsWithUpdatedSince;

    /** GET /api/integration/v1/stock?sku=&branch_code=&warehouse_code= (F2) */
    public function index(Request $request)
    {
        ['since' => $since, 'per_page' => $perPage] = $this->listParams($request);

        $q = DB::table('stocks')
            ->join('warehouses', 'warehouses.warehouse_code', '=', 'stocks.warehouse_code')
            ->select('stocks.sku', 'stocks.warehouse_code', 'warehouses.branch_code', 'stocks.quantity', 'stocks.updated_at')
            ->orderBy('stocks.sku')->orderBy('stocks.warehouse_code');

        foreach (['sku' => 'stocks.sku', 'warehouse_code' => 'stocks.warehouse_code', 'branch_code' => 'warehouses.branch_code'] as $param => $col) {
            if ($v = $request->query($param)) {
                $q->where($col, $v);
            }
        }
        $this->applySince($q, $since, 'stocks.updated_at');

        return IntegrationResponse::paginated($q->paginate($perPage), fn ($r) => [
            'sku' => $r->sku,
            'warehouse_code' => $r->warehouse_code,
            'branch_code' => $r->branch_code,
            'quantity' => (int) $r->quantity,
            'updated_at' => IntegrationResponse::date($r->updated_at),
        ]);
    }
}
