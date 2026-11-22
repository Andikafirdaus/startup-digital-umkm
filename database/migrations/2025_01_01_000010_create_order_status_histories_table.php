<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Riwayat perubahan status pesanan. Diisi setiap kali status pesanan berubah.
     * order_id cascade: riwayat ikut terhapus jika pesanan dihapus.
     * changed_by nullable: null berarti perubahan dilakukan otomatis oleh sistem
     *   (misalnya pembatalan otomatis 24 jam via scheduler).
     */
    public function up(): void
    {
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                  ->constrained('orders')
                  ->cascadeOnDelete();
            $table->string('status'); // Status baru setelah perubahan
            $table->text('note')->nullable(); // Catatan tambahan (alasan, dll)
            $table->foreignId('changed_by')
                  ->nullable()
                  ->constrained('users')
                  ->restrictOnDelete(); // Null jika diubah oleh sistem otomatis
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};
