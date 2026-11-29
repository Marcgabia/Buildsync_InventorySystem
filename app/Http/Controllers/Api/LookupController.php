<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Support\IntegrationResponse;

/** Read-only master-data copies for dropdowns and display. */
class LookupController extends Controller
{
    public function __invoke()
    {
        return IntegrationResponse::ok([
            'branches' => Branch::orderBy('branch_code')->get(['branch_code', 'name', 'city', 'status']),
            'suppliers' => Supplier::orderBy('supplier_code')->get(['supplier_code', 'name', 'status']),
            'supplier_products' => SupplierProduct::orderBy('sku')->get(['supplier_code', 'sku', 'unit_cost', 'lead_time_days', 'is_preferred']),
        ]);
    }
}
