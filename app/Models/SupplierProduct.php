<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** KOPYA galing PROC (read-only sa INV). */
class SupplierProduct extends Model
{
    protected $fillable = ['supplier_code', 'sku', 'unit_cost', 'lead_time_days', 'is_preferred', 'source_updated_at'];

    protected $casts = [
        'unit_cost' => 'decimal:2',
        'lead_time_days' => 'integer',
        'is_preferred' => 'boolean',
        'source_updated_at' => 'datetime',
    ];
}
