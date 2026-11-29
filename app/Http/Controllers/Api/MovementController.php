<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use App\Support\IntegrationResponse;
use App\Support\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MovementController extends Controller
{
    public function __construct(private StockMovementService $service)
    {
    }

    /** Movement history. Filter: movement_type, source_system, reference_number, sku, date_from, date_to */
    public function index(Request $request)
    {
        $q = StockMovement::with('items')->latest('id');

        foreach (['movement_type', 'source_system', 'warehouse_code'] as $f) {
            if ($v = $request->query($f)) {
                $q->where($f, $v);
            }
        }
        if ($ref = $request->query('reference_number')) {
            $q->where('reference_number', 'like', "%{$ref}%");
        }
        if ($sku = $request->query('sku')) {
            $q->whereHas('items', fn ($w) => $w->where('sku', $sku));
        }
        if ($from = $request->query('date_from')) {
            $q->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->query('date_to')) {
            $q->whereDate('created_at', '<=', $to);
        }

        $page = $q->paginate(min((int) $request->query('per_page', 50), 200));

        return IntegrationResponse::paginated($page, fn (StockMovement $m) => [
            'movement_number' => $m->movement_number,
            'movement_type' => $m->movement_type,
            'source_system' => $m->source_system,
            'reference_number' => $m->reference_number,
            'branch_code' => $m->branch_code,
            'warehouse_code' => $m->warehouse_code,
            'performed_by' => $m->performed_by,
            'remarks' => $m->remarks,
            'status' => $m->status,
            'created_at' => IntegrationResponse::date($m->created_at),
            'items' => $m->items->map->only(['sku', 'quantity', 'quantity_before', 'quantity_after']),
        ]);
    }

    /** Adjustment: ADJUSTMENT_IN o ADJUSTMENT_OUT, dumadaan sa parehong service. */
    public function adjust(Request $request)
    {
        $data = $request->validate([
            'warehouse_code' => ['required', 'string', 'exists:warehouses,warehouse_code'],
            'direction' => ['required', Rule::in(['IN', 'OUT'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku' => ['required', 'string'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->service->post([
            'movement_type' => 'ADJUSTMENT_'.$data['direction'],
            'source_system' => 'INV',
            'reference_number' => NumberGenerator::next('ADJ'),
            'warehouse_code' => $data['warehouse_code'],
            'performed_by' => $request->user()->employee_no,
            'remarks' => $data['remarks'] ?? null,
            'items' => $data['items'],
        ]);

        return IntegrationResponse::ok(['movement_number' => $result['movement']->movement_number], 'Adjustment posted', 201);
    }

    /** Transfer: TRANSFER_OUT sa pinanggalingan + TRANSFER_IN sa pupuntahan, sa iisang transaction. */
    public function transfer(Request $request)
    {
        $data = $request->validate([
            'from_warehouse_code' => ['required', 'string', 'exists:warehouses,warehouse_code'],
            'to_warehouse_code' => ['required', 'string', 'different:from_warehouse_code', 'exists:warehouses,warehouse_code'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku' => ['required', 'string'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $numbers = DB::transaction(function () use ($data, $request) {
            $ref = NumberGenerator::next('TRF');
            $common = [
                'source_system' => 'INV',
                'performed_by' => $request->user()->employee_no,
                'remarks' => $data['remarks'] ?? "Transfer {$data['from_warehouse_code']} → {$data['to_warehouse_code']}",
                'items' => $data['items'],
            ];
            $out = $this->service->post($common + [
                'movement_type' => 'TRANSFER_OUT',
                'reference_number' => "{$ref}-OUT",
                'warehouse_code' => $data['from_warehouse_code'],
            ]);
            $in = $this->service->post($common + [
                'movement_type' => 'TRANSFER_IN',
                'reference_number' => "{$ref}-IN",
                'warehouse_code' => $data['to_warehouse_code'],
            ]);

            return [
                'transfer_number' => $ref,
                'out_movement_number' => $out['movement']->movement_number,
                'in_movement_number' => $in['movement']->movement_number,
            ];
        });

        return IntegrationResponse::ok($numbers, 'Transfer posted', 201);
    }
}
