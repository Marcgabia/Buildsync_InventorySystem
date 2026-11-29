<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    /** Mga movement type na BAWAS sa stock. */
    public const OUT_TYPES = ['SALE_OUT', 'SUPPLIER_RETURN_OUT', 'ADJUSTMENT_OUT', 'TRANSFER_OUT'];

    /** Mga movement type na DAGDAG sa stock. */
    public const IN_TYPES = ['SALE_RETURN', 'PURCHASE_IN', 'OPENING_BALANCE', 'ADJUSTMENT_IN', 'TRANSFER_IN'];

    /** Anong movement type ang puwede sa bawat source_system (A3). */
    public const TYPES_BY_SOURCE = [
        'CRM' => ['SALE_OUT', 'SALE_RETURN'],
        'PROC' => ['PURCHASE_IN', 'SUPPLIER_RETURN_OUT'],
        'INV' => ['OPENING_BALANCE', 'ADJUSTMENT_IN', 'ADJUSTMENT_OUT', 'TRANSFER_OUT', 'TRANSFER_IN'],
    ];

    protected $fillable = [
        'movement_number', 'movement_type', 'source_system', 'reference_number', 'branch_code',
        'warehouse_code', 'performed_by', 'remarks', 'status',
    ];

    public function items()
    {
        return $this->hasMany(StockMovementItem::class);
    }

    public static function isOut(string $type): bool
    {
        return in_array($type, self::OUT_TYPES, true);
    }
}
