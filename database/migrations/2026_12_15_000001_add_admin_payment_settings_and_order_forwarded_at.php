<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $table) {
            $table->string('payment_bank_name')->nullable();
            $table->string('payment_account_name')->nullable();
            $table->string('payment_account_number', 30)->nullable();
            $table->string('payment_qris_path')->nullable();
        });
        Schema::table('orders', fn (Blueprint $table) => $table->timestamp('forwarded_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('forwarded_at'));
        Schema::table('store_settings', fn (Blueprint $table) => $table->dropColumn([
            'payment_bank_name', 'payment_account_name', 'payment_account_number', 'payment_qris_path',
        ]));
    }
};
