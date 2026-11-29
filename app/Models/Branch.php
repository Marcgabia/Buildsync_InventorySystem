<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only copy owned by HR. */
class Branch extends Model
{
    protected $fillable = ['branch_code', 'name', 'city', 'status', 'source_updated_at'];

    protected $casts = ['source_updated_at' => 'datetime'];
}
