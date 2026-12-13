<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('umkm_id')->nullable()->constrained('umkms')->restrictOnDelete();
        });
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedInteger('base_price')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('base_price'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('umkm_id'));
    }
};
