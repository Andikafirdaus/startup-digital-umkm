<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * cart_items bergantung pada carts dan products.
     * cart_id cascade (item ikut hapus jika keranjang dihapus).
     * product_id restrict (produk tidak bisa dihapus jika masih di keranjang).
     */
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')
                  ->constrained('carts')
                  ->cascadeOnDelete();
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->restrictOnDelete();
            $table->integer('quantity'); // Harus > 0, divalidasi di aplikasi
            $table->integer('price'); // Harga sementara saat ditambah ke keranjang (Rupiah)
            $table->timestamps();

            // Satu produk hanya muncul satu baris per keranjang
            $table->unique(['cart_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
