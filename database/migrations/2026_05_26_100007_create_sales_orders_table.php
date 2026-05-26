<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sales Orders
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('no_so')->unique();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->date('tanggal');
            $table->text('alamat_pengiriman')->nullable();
            $table->enum('status', ['draft', 'disetujui', 'diproses', 'dikirim', 'selesai', 'dibatalkan'])->default('draft');
            $table->decimal('total', 15, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->integer('qty_order');
            $table->integer('qty_sent')->default(0);
            $table->foreignId('unit_id')->constrained();
            $table->decimal('harga_jual', 15, 2)->default(0);
            $table->timestamps();
        });

        // Picking Lists
        Schema::create('picking_lists', function (Blueprint $table) {
            $table->id();
            $table->string('no_pl')->unique();
            $table->foreignId('sales_order_id')->constrained();
            $table->date('tanggal');
            $table->enum('status', ['draft', 'diproses', 'selesai', 'dibatalkan'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('picking_list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('picking_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sales_order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('qty_pick');
            $table->integer('qty_actual')->default(0);
            $table->foreignId('unit_id')->constrained();
            $table->timestamps();
        });

        // Delivery Orders
        Schema::create('delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->string('no_do')->unique();
            $table->foreignId('picking_list_id')->constrained();
            $table->foreignId('customer_id')->constrained();
            $table->date('tanggal');
            $table->string('no_resi')->nullable();
            $table->string('kurir')->nullable();
            $table->string('nama_kendaraan')->nullable();
            $table->enum('status', ['draft', 'dikirim', 'diterima', 'dibatalkan'])->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_orders');
        Schema::dropIfExists('picking_list_items');
        Schema::dropIfExists('picking_lists');
        Schema::dropIfExists('sales_order_items');
        Schema::dropIfExists('sales_orders');
    }
};
