<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Zona pengiriman berdasarkan jarak (km), ongkir sesuai zona.
     * Data zona disimpan di database, bukan hardcode, agar admin bisa mengubah.
     */
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Contoh: "Zona 1 (0-3 km)"
            $table->decimal('min_distance', 5, 1); // Jarak minimum dalam km
            $table->decimal('max_distance', 5, 1); // Jarak maksimum dalam km
            $table->integer('shipping_cost'); // Ongkir dalam Rupiah
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_zones');
    }
};
