<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LowStockAlert extends Model
{
    protected $fillable = [
        'alert_number', 'sku', 'warehouse_code', 'branch_code', 'quantity_at_alert',
        'reorder_level', 'status', 'pr_number', 'closed_at',
    ];

    protected $casts = [
        'closed_at' => 'datetime',
        'quantity_at_alert' => 'integer',
        'reorder_level' => 'integer',
    ];
}
