<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stock Transfers
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('no_transfer')->unique();
            $table->foreignId('warehouse_from_id')->constrained('warehouses');
            $table->foreignId('warehouse_to_id')->constrained('warehouses');
            $table->date('tanggal');
            $table->enum('status', ['draft', 'disetujui', 'dalam_perjalanan', 'diterima', 'dibatalkan'])->default('draft');
            $table->text('catatan')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->integer('qty');
            $table->foreignId('unit_id')->constrained();
            $table->foreignId('location_from_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('location_to_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->timestamps();
        });

        // Stock Takes
        Schema::create('stock_takes', function (Blueprint $table) {
            $table->id();
            $table->string('no_opname')->unique();
            $table->foreignId('warehouse_id')->constrained();
            $table->enum('metode', ['full', 'cycle_count'])->default('full');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->enum('status', ['draft', 'berlangsung', 'selesai', 'dibatalkan'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('stock_take_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_take_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('qty_sistem')->default(0);
            $table->integer('qty_fisik')->default(0);
            $table->integer('qty_selisih')->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_take_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->integer('adjustment_qty');
            $table->text('reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_take_items');
        Schema::dropIfExists('stock_takes');
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
    }
};
