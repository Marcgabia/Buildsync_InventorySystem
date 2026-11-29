<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data owned by INV (A3): products, warehouses, stocks, stock movements, low-stock alerts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('name');
            $table->string('category')->nullable();
            $table->string('unit')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->decimal('cost', 12, 2)->default(0);
            $table->unsignedInteger('reorder_level')->default(0);
            $table->unsignedInteger('reorder_quantity')->default(0);
            $table->string('preferred_supplier_code')->nullable();
            $table->string('status')->default('Active'); // Active / Inactive
            $table->timestamps();
            $table->index('updated_at');
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('warehouse_code')->unique();
            $table->string('name');
            $table->string('branch_code')->index();
            $table->boolean('is_default')->default(false); // one default per branch (enforced by the application)
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->string('sku');
            $table->string('warehouse_code');
            $table->unsignedInteger('quantity')->default(0); // never negative
            $table->timestamps();

            $table->unique(['sku', 'warehouse_code']);
            $table->index('warehouse_code');
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->string('movement_number')->unique();
            $table->string('movement_type', 30)->index();
            $table->string('source_system', 10);
            $table->string('reference_number');
            $table->string('branch_code')->index();
            $table->string('warehouse_code')->index();
            $table->string('performed_by')->nullable();
            $table->string('remarks')->nullable();
            $table->string('status')->default('posted');
            $table->timestamps();

            $table->unique(['source_system', 'reference_number']);
        });

        Schema::create('stock_movement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_movement_id')->constrained('stock_movements')->cascadeOnDelete();
            $table->string('sku')->index();
            $table->unsignedInteger('quantity'); // always positive; movement_type decides the direction
            $table->unsignedInteger('quantity_before');
            $table->unsignedInteger('quantity_after');
        });

        Schema::create('low_stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('alert_number')->unique();
            $table->string('sku');
            $table->string('warehouse_code');
            $table->string('branch_code');
            $table->unsignedInteger('quantity_at_alert');
            $table->unsignedInteger('reorder_level');
            $table->string('status')->default('Open'); // Open / Closed
            $table->string('pr_number')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['sku', 'warehouse_code', 'status']);
        });

        // Daily counters for PREFIX-YYYYMMDD-0001 numbers (row is locked while a number is generated).
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('sequence_key')->unique(); // hal. SM-20261126
            $table->unsignedInteger('last_value')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
        Schema::dropIfExists('low_stock_alerts');
        Schema::dropIfExists('stock_movement_items');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stocks');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('products');
    }
};
