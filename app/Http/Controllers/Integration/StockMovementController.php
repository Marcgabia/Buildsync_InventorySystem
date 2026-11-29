<?php

namespace App\Http\Controllers\Integration;

use App\Http\Controllers\Controller;
use App\Services\StockMovementService;
use App\Support\IntegrationResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockMovementController extends Controller
{
    /**
     * POST /api/integration/v1/stock-movements (F3 from CRM, F5 from PROC). Body defined in B9.
     *  201 → created;  200 → repeat (same source_system + reference_number);  422 → invalid data / insufficient stock.
     */
    public function store(Request $request, StockMovementService $service)
    {
        $data = $request->validate([
            'movement_type' => ['required', 'string', Rule::in(['SALE_OUT', 'SALE_RETURN', 'PURCHASE_IN', 'SUPPLIER_RETURN_OUT'])],
            'source_system' => ['required', 'string', Rule::in(['CRM', 'PROC'])],
            'reference_number' => ['required', 'string', 'max:100'],
            'branch_code' => ['required', 'string'],
            'warehouse_code' => ['nullable', 'string'],
            'performed_by' => ['nullable', 'string', 'max:50'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku' => ['required', 'string'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $result = $service->post($data);

        return IntegrationResponse::ok(
            ['movement_number' => $result['movement']->movement_number, 'status' => $result['movement']->status],
            $result['created'] ? 'Stock movement posted' : 'Already received (no duplicate)',
            $result['created'] ? 201 : 200
        );
    }
}
