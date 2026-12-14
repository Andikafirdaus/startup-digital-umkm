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
     * Idempoten: hanya memproses pesanan yang masih pending_payment atau payment_rejected.
     */
    public static function expireOverdueOrders(): void
    {
        $overdueOrders = Order::with(['items.product', 'payment'])
            ->whereIn('status', [
                Order::STATUS_AWAITING_CONFIRMATION,
                Order::STATUS_PENDING_PAYMENT,
                Order::STATUS_PAYMENT_REJECTED,
            ])
            ->whereNotNull('payment_deadline')
            ->where('payment_deadline', '<', now())
            ->get();

        foreach ($overdueOrders as $order) {
            try {
                self::transition(
                    $order,
                    Order::STATUS_EXPIRED,
                    $order->status === Order::STATUS_AWAITING_CONFIRMATION
                        ? 'Tidak dikonfirmasi admin dalam batas waktu'
                        : 'Otomatis kedaluwarsa karena melewati batas waktu 24 jam.',
                    null, // sistem otomatis
                    [
                        'cancelled_at' => now(),
                        'cancellation_reason' => $order->status === Order::STATUS_AWAITING_CONFIRMATION
                            ? 'Tidak dikonfirmasi admin dalam batas waktu'
                            : 'Batas waktu pembayaran 24 jam telah berakhir.',
                    ]
                );
            } catch (\RuntimeException) {
                // Jika transisi ditolak (mis. status sudah berubah), lewati
                continue;
            }
        }
    }

    /**
     * Ubah status pesanan dengan aturan transisi yang ketat.
     *
     * Semua perubahan status pesanan WAJIB lewat method ini.
     * Method ini:
     * 1. Mengunci baris pesanan (lockForUpdate)
     * 2. Mengecek aturan transisi (canTransitionTo)
     * 3. Memperbarui status
     * 4. Menangani efek samping (payment, stock)
     * 5. Mencatat riwayat status
     *
     * @throws \RuntimeException jika transisi tidak diizinkan
     */
    public static function transition(Order $order, string $to, ?string $note = null, ?int $userId = null, array $extra = []): void
    {
        DB::transaction(function () use ($order, $to, $note, $userId, $extra) {
            // 1. Kunci baris pesanan
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
            $order->status = $lockedOrder->status; // refresh status terkini

            // 2. Cek transisi diizinkan
            if (! $order->canTransitionTo($to)) {
                throw new \RuntimeException("Perpindahan status dari '{$order->status}' ke '{$to}' tidak diizinkan.");
            }

            $from = $order->status;

            // 3. Efek samping sebelum update
            $paymentUpdates = [];
            $stockRestore = false;

            if ($to === Order::STATUS_CANCELLED) {
                $stockRestore = true;
                // B6: payment menjadi cancelled (kecuali sudah verified)
                if ($order->payment && $order->payment->status !== Payment::STATUS_VERIFIED) {
                    $paymentUpdates['status'] = Payment::STATUS_CANCELLED;
                }
                if ($order->payment && $order->payment->status === Payment::STATUS_VERIFIED) {
                    $note = ($note ? $note.' ' : '').'Pembeli dapat mengajukan pengembalian dana melalui halaman pesanan.';
                }
            }

            if ($to === Order::STATUS_EXPIRED) {
                $stockRestore = true;
                if ($order->payment) {
                    $paymentUpdates['status'] = Payment::STATUS_EXPIRED;
                }
            }

            if ($to === Order::STATUS_COMPLETED && $order->isCod()) {
                // B5: COD selesai -> payment cod_received
                if ($order->payment) {
                    $paymentUpdates['status'] = Payment::STATUS_COD_RECEIVED;
                    $paymentUpdates['paid_at'] = now();
                }
            }

            // 4. Restore stok jika pembatalan/kedaluwarsa (C2: terpusat di restoreStock)
            if ($stockRestore) {
                self::restoreStock($order);
            }

            // 5. Update order
            $order->update([
                'status' => $to,
            ] + $extra);

            // 6. Update payment jika ada
            if ($order->payment && ! empty($paymentUpdates)) {
                $order->payment->update($paymentUpdates);
            }

            // 7. Catatan riwayat
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $to,
                'note' => $note,
                'changed_by' => $userId,
            ]);

            if ($to === Order::STATUS_CONFIRMED && in_array($from, [
                Order::STATUS_AWAITING_CONFIRMATION,
                Order::STATUS_PAYMENT_REVIEW,
                Order::STATUS_PAYMENT_VERIFIED,
            ], true)) {
                DB::afterCommit(function () use ($order) {
                    try {
                        $order->load('umkm');
                        $email = $order->umkm?->email;
                        if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            \Illuminate\Support\Facades\Mail::to($email)->send(new \App\Mail\OrderConfirmedUmkmMail($order));
                        }
                    } catch (\Throwable $exception) {
                        report($exception);
                    }
                });
            }
        });
    }

    /**
     * Kembalikan stok semua item bertipe stock milik pesanan ini (C2).
     *
     * Hanya boleh dipanggil dari dalam transition() yang sudah memegang
     * lock baris pesanan dan sudah memastikan transisi ke cancelled/expired
     * diizinkan dari status saat ini. Dengan begitu klik ganda atau dua
     * request bersamaan tidak menambah stok dua kali, karena hanya satu
     * request yang lolos pemeriksaan transisi; request berikutnya akan
     * melihat status terminal (cancelled/expired) yang tidak punya
     * transisi keluar dan ditolak sebelum sampai ke sini.
     *
     * Metode ini tidak membuka transaksi sendiri: ia memakai transaksi
     * milik transition(). Produk preorder tidak pernah diubah stoknya.
     */
    public static function restoreStock(Order $order): void
    {
        foreach ($order->items as $item) {
            if ($item->product && $item->product->isStock()) {
                $item->product->increment('stock', $item->quantity);
            }
        }
    }

    /**
     * Label status pesanan dalam Bahasa Indonesia.
     */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            Order::STATUS_AWAITING_CONFIRMATION => 'Menunggu konfirmasi admin',
            Order::STATUS_PENDING_PAYMENT => 'Menunggu Pembayaran',
            Order::STATUS_PAYMENT_REVIEW => 'Menunggu Verifikasi',
            Order::STATUS_PAYMENT_VERIFIED => 'Pembayaran Dikonfirmasi',
            Order::STATUS_CONFIRMED => 'Dikonfirmasi',
            Order::STATUS_PROCESSING => 'Diproses',
            Order::STATUS_READY_FOR_PICKUP => 'Siap Diambil',
            Order::STATUS_READY_FOR_DELIVERY => 'Siap Dikirim / Dikirim',
            Order::STATUS_COMPLETED => 'Selesai',
            Order::STATUS_CANCELLATION_REQUESTED => 'Pengajuan Batal',
            Order::STATUS_CANCELLED => 'Dibatalkan',
            Order::STATUS_PAYMENT_REJECTED => 'Pembayaran Ditolak',
            Order::STATUS_EXPIRED => 'Kedaluwarsa',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    /**
     * Kelas badge Tailwind untuk status pesanan.
     */
    public static function statusBadgeClass(string $status): string
    {
        return match ($status) {
            Order::STATUS_AWAITING_CONFIRMATION,
            Order::STATUS_PENDING_PAYMENT => 'bg-amber-50 text-amber-700 border-amber-200',
            Order::STATUS_PAYMENT_REVIEW => 'bg-blue-50 text-blue-700 border-blue-200',
            Order::STATUS_PAYMENT_VERIFIED,
            Order::STATUS_CONFIRMED => 'bg-sage-50 text-sage-800 border-sage-200',
            Order::STATUS_PROCESSING => 'bg-terracotta-50 text-terracotta border-terracotta-200',
            Order::STATUS_READY_FOR_PICKUP,
            Order::STATUS_READY_FOR_DELIVERY => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            Order::STATUS_COMPLETED => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            Order::STATUS_PAYMENT_REJECTED,
            Order::STATUS_CANCELLED,
            Order::STATUS_EXPIRED => 'bg-red-50 text-red-700 border-red-200',
            default => 'bg-cream-100 text-brown-700 border-cream-200',
        };
    }
}
