<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Galing HR (A3): code lang ang ugnayan, hindi id.
            $table->string('employee_no')->nullable()->unique()->after('id');
            $table->string('employment_status')->nullable()->after('password');
            $table->boolean('can_login')->default(true)->after('employment_status');
            // Role sa loob ng INV: Admin, Manager, Inventory Clerk.
            $table->string('role')->default('Inventory Clerk')->after('can_login');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['employee_no']);
            $table->dropColumn(['employee_no', 'employment_status', 'can_login', 'role']);
        });
    }
};
