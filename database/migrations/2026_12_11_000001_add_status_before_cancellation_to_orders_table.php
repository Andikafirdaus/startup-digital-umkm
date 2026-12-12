<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Status pesanan sebelum dibatalkan (untuk alur cancellation_requested).
            // Nullable karena hanya diisi saat pembeli mengajukan pembatalan
            // dari status non-terminal (confirmed, processing, ready_*).
            $table->string('status_before_cancellation')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('status_before_cancellation');
        });
    }
};
