<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Snapshot item pesanan. Menyimpan nama dan harga produk saat pesanan dibuat
     * sehingga riwayat tidak berubah meski produk diedit admin.
     * order_id cascade: item ikut terhapus jika pesanan dihapus.
     * product_id restrict: produk tidak bisa dihapus jika pernah dipesan (data historis).
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                  ->constrained('orders')
                  ->cascadeOnDelete();
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->restrictOnDelete(); // Produk tidak dihapus permanen (pakai is_active)
            $table->string('product_name'); // Snapshot nama produk saat pesanan dibuat
            $table->integer('price'); // Snapshot harga per unit saat pesanan dibuat (Rupiah)
            $table->integer('quantity');
            $table->integer('subtotal'); // price * quantity, dihitung saat pesanan dibuat
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
