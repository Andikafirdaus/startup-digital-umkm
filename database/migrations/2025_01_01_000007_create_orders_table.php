<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel utama pesanan. Bergantung pada users dan shipping_zones.
     * user_id restrict: user tidak bisa dihapus selama punya pesanan (data historis).
     * shipping_zone_id nullable + restrict: boleh kosong untuk pickup, ada FK jika diisi.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained('users')
                  ->restrictOnDelete(); // Data pesanan harus tetap ada
            $table->string('order_number')->unique(); // Format: MD-YYYYMMDD-XXXXX
            $table->integer('subtotal'); // Total harga produk saja (Rupiah)
            $table->string('delivery_method', 20); // 'delivery' atau 'pickup'
            $table->foreignId('shipping_zone_id')
                  ->nullable()
                  ->constrained('shipping_zones')
                  ->restrictOnDelete(); // Nullable: kosong untuk pickup
            $table->decimal('distance', 5, 1)->nullable(); // Jarak dalam km, null untuk pickup. // TBD: apakah admin boleh mengubah ongkir manual
            $table->integer('shipping_cost')->default(0); // 0 untuk pickup
            $table->string('recipient_name');
            $table->string('recipient_phone');
            $table->text('delivery_address')->nullable(); // Wajib untuk delivery, null untuk pickup
            $table->string('payment_method', 20); // 'transfer' atau 'cod'
            $table->datetime('payment_deadline')->nullable(); // 24 jam setelah pesanan transfer dibuat
            $table->string('status')->default('pending_payment');
            // Status: pending_payment, payment_review, payment_verified, confirmed,
            //         processing, ready_for_pickup, ready_for_delivery, completed,
            //         cancellation_requested, cancelled, payment_rejected, expired
            $table->text('cancellation_reason')->nullable();
            $table->text('admin_note')->nullable();
            $table->text('notes')->nullable(); // Catatan dari pembeli
            $table->datetime('confirmed_at')->nullable();
            $table->datetime('completed_at')->nullable();
            $table->datetime('cancelled_at')->nullable();
            $table->timestamps();

            // Index untuk query yang sering dipakai
            $table->index('status');
            $table->index('user_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
