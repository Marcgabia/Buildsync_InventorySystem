<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** KOPYA galing PROC (read-only sa INV). */
class Supplier extends Model
{
    protected $fillable = ['supplier_code', 'name', 'contact_person', 'email', 'phone', 'status', 'source_updated_at'];

    protected $casts = ['source_updated_at' => 'datetime'];
}
