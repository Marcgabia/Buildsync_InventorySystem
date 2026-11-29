<?php

namespace App\Models;

use App\Support\IntegrationResponse;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'sku', 'name', 'category', 'unit', 'price', 'cost', 'reorder_level',
        'reorder_quantity', 'preferred_supplier_code', 'status',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost' => 'decimal:2',
        'reorder_level' => 'integer',
        'reorder_quantity' => 'integer',
    ];

    public function stocks()
    {
        return $this->hasMany(Stock::class, 'sku', 'sku');
    }

    /** Format para sa GET /products (B9). */
    public function toIntegrationArray(): array
    {
        return [
            'sku' => $this->sku,
            'name' => $this->name,
            'category' => $this->category,
            'unit' => $this->unit,
            'price' => number_format((float) $this->price, 2, '.', ''),
            'cost' => number_format((float) $this->cost, 2, '.', ''),
            'reorder_level' => (int) $this->reorder_level,
            'reorder_quantity' => (int) $this->reorder_quantity,
            'preferred_supplier_code' => $this->preferred_supplier_code,
            'status' => $this->status,
            'updated_at' => IntegrationResponse::date($this->updated_at),
        ];
    }
}
