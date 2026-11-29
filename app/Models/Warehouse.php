<?php

namespace App\Models;

use App\Support\IntegrationResponse;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $fillable = ['warehouse_code', 'name', 'branch_code', 'is_default', 'status'];

    protected $casts = ['is_default' => 'boolean'];

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_code', 'branch_code');
    }

    /** Ang default na warehouse ng isang branch (ginagamit kapag null ang warehouse_code). */
    public static function defaultFor(string $branchCode): ?self
    {
        return static::where('branch_code', $branchCode)
            ->where('is_default', true)
            ->where('status', 'Active')
            ->first();
    }

    public function toIntegrationArray(): array
    {
        return [
            'warehouse_code' => $this->warehouse_code,
            'name' => $this->name,
            'branch_code' => $this->branch_code,
            'is_default' => (bool) $this->is_default,
            'status' => $this->status,
            'updated_at' => IntegrationResponse::date($this->updated_at),
        ];
    }
}
