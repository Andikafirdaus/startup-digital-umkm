<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('umkm_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('umkm_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->enum('direction', ['admin_pays_umkm', 'umkm_pays_admin', 'even']);
            $table->unsignedInteger('orders_count');
            $table->bigInteger('total_sales');
            $table->bigInteger('total_umkm_share');
            $table->bigInteger('total_admin_income');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('note', 300)->nullable();
            $table->foreignId('settled_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('settled_at');
            $table->timestamps();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('settlement_id')->nullable()->constrained('umkm_settlements')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('settlement_id'));
        Schema::dropIfExists('umkm_settlements');
    }
};
