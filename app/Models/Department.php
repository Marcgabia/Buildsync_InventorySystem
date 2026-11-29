<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only copy owned by HR. */
class Department extends Model
{
    protected $fillable = ['department_code', 'name', 'status', 'source_updated_at'];

    protected $casts = ['source_updated_at' => 'datetime'];
}
