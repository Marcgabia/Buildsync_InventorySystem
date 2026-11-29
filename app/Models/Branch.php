<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** KOPYA galing HR (read-only sa INV). */
class Branch extends Model
{
    protected $fillable = ['branch_code', 'name', 'city', 'status', 'source_updated_at'];

    protected $casts = ['source_updated_at' => 'datetime'];
}
