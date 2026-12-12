<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class OrdersExpireOverdue extends Command
{
    /**
     * Jalankan pembatalan otomatis pesanan transfer yang melewati batas pembayaran 24 jam.
     *
     * Dipanggil oleh scheduler (lihat routes/console.php) atau secara manual:
     *   php artisan orders:expire-overdue
     */
    protected $signature = 'orders:expire-overdue';

    protected $description = 'Tandai kedaluwarsa pesanan yang melewati batas pembayaran atau konfirmasi admin';

    public function handle(): int
    {
        OrderService::expireOverdueOrders();

        $this->info('Pembatalan otomatis pesanan kedaluwarsa selesai.');

        return self::SUCCESS;
    }
}
