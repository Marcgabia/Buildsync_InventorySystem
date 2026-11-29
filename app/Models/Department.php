<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** KOPYA galing HR (read-only sa INV). */
class Department extends Model
{
    protected $fillable = ['department_code', 'name', 'status', 'source_updated_at'];

    protected $casts = ['source_updated_at' => 'datetime'];
}
