<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * products bergantung pada categories, jadi categories harus dibuat lebih dulu.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                  ->constrained('categories')
                  ->restrictOnDelete(); // Kategori tidak bisa dihapus jika masih ada produk
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description');
            $table->integer('price'); // Rupiah, tanpa desimal
            $table->string('image')->nullable();
            $table->string('sales_type', 20); // 'stock' atau 'preorder'
            $table->integer('stock')->nullable(); // null untuk preorder
            $table->string('preorder_duration')->nullable(); // Estimasi waktu pembuatan, null untuk stok. // TBD: batas maksimal preorder belum ditentukan
            $table->boolean('is_best_seller')->default(false);
            $table->boolean('is_recommended')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Index untuk query katalog aktif
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
