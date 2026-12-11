<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Batalkan otomatis pesanan transfer yang melewati batas waktu 24 jam.
     */
    public static function expireOverdueOrders(): void
    {
        $overdueOrders = Order::with(['items.product', 'payment'])
            ->whereIn('status', [
                Order::STATUS_PENDING_PAYMENT,
                Order::STATUS_PAYMENT_REJECTED,
            ])
            ->whereNotNull('payment_deadline')
            ->where('payment_deadline', '<', now())
            ->get();

        foreach ($overdueOrders as $order) {
            DB::transaction(function () use ($order) {
                $fromStatus = $order->status;

                foreach ($order->items as $item) {
                    if ($item->product && $item->product->isStock()) {
                        $item->product->increment('stock', $item->quantity);
                    }
                }

                $order->update([
                    'status'              => Order::STATUS_EXPIRED,
                    'cancelled_at'        => now(),
                    'cancellation_reason' => 'Batas waktu pembayaran 24 jam telah berakhir.',
                ]);

                if ($order->payment) {
                    $order->payment->update([
                        'status' => Payment::STATUS_EXPIRED,
                    ]);
                }

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => Order::STATUS_EXPIRED,
                    'note' => 'Otomatis kedaluwarsa karena melewati batas waktu 24 jam.',
                    'changed_by' => null,
                ]);
            });
        }
    }

    /**
     * Label status pesanan dalam Bahasa Indonesia.
     */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            Order::STATUS_PENDING_PAYMENT        => 'Menunggu Pembayaran',
            Order::STATUS_PAYMENT_REVIEW         => 'Menunggu Verifikasi',
            Order::STATUS_PAYMENT_VERIFIED       => 'Pembayaran Dikonfirmasi',
            Order::STATUS_CONFIRMED              => 'Dikonfirmasi',
            Order::STATUS_PROCESSING             => 'Diproses',
            Order::STATUS_READY_FOR_PICKUP       => 'Siap Diambil',
            Order::STATUS_READY_FOR_DELIVERY     => 'Siap Dikirim / Dikirim',
            Order::STATUS_COMPLETED              => 'Selesai',
            Order::STATUS_CANCELLATION_REQUESTED => 'Pengajuan Batal',
            Order::STATUS_CANCELLED              => 'Dibatalkan',
            Order::STATUS_PAYMENT_REJECTED       => 'Pembayaran Ditolak',
            Order::STATUS_EXPIRED                => 'Kedaluwarsa',
            default                              => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    /**
     * Kelas badge Tailwind untuk status pesanan.
     */
    public static function statusBadgeClass(string $status): string
    {
        return match ($status) {
            Order::STATUS_PENDING_PAYMENT        => 'bg-amber-50 text-amber-700 border-amber-200',
            Order::STATUS_PAYMENT_REVIEW         => 'bg-blue-50 text-blue-700 border-blue-200',
            Order::STATUS_PAYMENT_VERIFIED,
            Order::STATUS_CONFIRMED              => 'bg-sage-50 text-sage-800 border-sage-200',
            Order::STATUS_PROCESSING             => 'bg-terracotta-50 text-terracotta border-terracotta-200',
            Order::STATUS_READY_FOR_PICKUP,
            Order::STATUS_READY_FOR_DELIVERY     => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            Order::STATUS_COMPLETED              => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            Order::STATUS_PAYMENT_REJECTED,
            Order::STATUS_CANCELLED,
            Order::STATUS_EXPIRED                => 'bg-red-50 text-red-700 border-red-200',
            default                              => 'bg-cream-100 text-brown-700 border-cream-200',
        };
    }
}
