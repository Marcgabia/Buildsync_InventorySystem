<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read-only copy owned by HR. */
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

    /** B7: can_login is true only for Active or On Leave employees. */
    public static function canLoginFor(?string $status): bool
    {
        return in_array($status, ['Active', 'On Leave'], true);
    }
}
