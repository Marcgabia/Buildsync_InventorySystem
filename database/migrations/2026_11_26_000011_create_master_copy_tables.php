<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only copies of master data owned by HR and PROC (A3).
 * The business code is unique, not the id (B4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('branch_code')->unique();
            $table->string('name');
            $table->string('city')->nullable();
            $table->string('status')->default('Active');
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('department_code')->unique();
            $table->string('name');
            $table->string('status')->default('Active');
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_no')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('branch_code')->nullable()->index();
            $table->string('department_code')->nullable()->index();
            $table->string('position')->nullable();
            $table->string('employment_status')->default('Active');
            $table->boolean('can_login')->default(true);
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('supplier_code')->unique();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('status')->default('Active');
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_products', function (Blueprint $table) {
            $table->id();
            $table->string('supplier_code');
            $table->string('sku')->index();
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->boolean('is_preferred')->default(false);
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamps();

            $table->unique(['supplier_code', 'sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_products');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('branches');
    }
};
