<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('base_price')->default(0);
        });
        DB::table('products')->update(['base_price' => DB::raw('price')]);
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['umkm_name', 'umkm_origin']));
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('base_price');
            $table->string('umkm_name', 100)->nullable();
            $table->string('umkm_origin', 100)->nullable();
        });
    }
};
