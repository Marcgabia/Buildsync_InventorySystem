<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Bilang ng stock bawat SKU bawat warehouse.
 * HUWAG itong i-update nang direkta: laging dumaan sa StockMovementService::post().
 */
class Stock extends Model
{
    protected $fillable = ['sku', 'warehouse_code', 'quantity'];

    protected $casts = ['quantity' => 'integer'];

    public function product()
    {
        return $this->belongsTo(Product::class, 'sku', 'sku');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_code', 'warehouse_code');
    }
}
