<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Satu pembayaran per pesanan (unique pada order_id).
     * verified_by FK ke users (admin yang memverifikasi), nullable.
     * Bukti file disimpan di storage privat dengan nama acak (implementasi di tahap lain).
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                  ->unique()
                  ->constrained('orders')
                  ->cascadeOnDelete();
            $table->string('payment_method', 20); // 'transfer' atau 'cod'
            $table->integer('amount'); // Jumlah yang harus dibayar (Rupiah)

            // Kolom bukti transfer (hanya diisi untuk metode transfer)
            $table->string('proof_file')->nullable();          // Nama file acak di storage
            $table->string('proof_original_name')->nullable(); // Nama file asli dari pembeli
            $table->string('proof_mime_type')->nullable();     // MIME type (image/jpeg, dll)
            $table->unsignedBigInteger('proof_size')->nullable(); // Ukuran file dalam bytes

            $table->string('status');
            // Status: pending, waiting_verification, verified, rejected, expired,
            //         cod_pending, cod_received
            $table->text('rejection_reason')->nullable();
            $table->datetime('paid_at')->nullable();      // Waktu pembeli upload bukti
            $table->datetime('verified_at')->nullable();  // Waktu admin verifikasi
            $table->foreignId('verified_by')
                  ->nullable()
                  ->constrained('users')
                  ->restrictOnDelete(); // Admin verifikator, nullable
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
