<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** KOPYA galing HR (read-only sa INV). */
class Employee extends Model
{
    protected $fillable = [
        'employee_no', 'first_name', 'last_name', 'email', 'branch_code', 'department_code',
        'position', 'employment_status', 'can_login', 'source_updated_at',
    ];

    protected $casts = [
        'can_login' => 'boolean',
        'source_updated_at' => 'datetime',
    ];

    /** B7: true lang ang can_login kung Active o On Leave. */
    public static function canLoginFor(?string $status): bool
    {
        return in_array($status, ['Active', 'On Leave'], true);
    }
}
