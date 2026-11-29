<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LowStockAlert;
use App\Support\IntegrationResponse;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    public function index(Request $request)
    {
        $q = LowStockAlert::latest('id');
        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }

        return IntegrationResponse::ok($q->limit(500)->get()->map(fn (LowStockAlert $a) => [
            'alert_number' => $a->alert_number,
            'sku' => $a->sku,
            'warehouse_code' => $a->warehouse_code,
            'branch_code' => $a->branch_code,
            'quantity_at_alert' => $a->quantity_at_alert,
            'reorder_level' => $a->reorder_level,
            'status' => $a->status,
            'pr_number' => $a->pr_number,
            'created_at' => IntegrationResponse::date($a->created_at),
            'closed_at' => IntegrationResponse::date($a->closed_at),
        ]));
    }
}
