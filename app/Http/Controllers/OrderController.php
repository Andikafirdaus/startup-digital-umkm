<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class OrderController extends Controller
{
    /**
     * Daftar riwayat pesanan milik pembeli.
     */
    public function index(Request $request): View
    {
        OrderService::expireOverdueOrders();

        $orders = Order::with(['items', 'payment', 'shippingZone', 'umkm:id,name,region'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    /**
     * Detail pesanan pembeli + form upload bukti bayar.
     */
    public function show(Request $request, Order $order): View
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        OrderService::expireOverdueOrders();
        $order->refresh();
        $order->load(['items.product', 'payment', 'shippingZone', 'statusHistories.changedBy', 'umkm:id,name,region,address,latitude,longitude']);

        return view('orders.show', compact('order'));
    }

    /**
     * Upload bukti pembayaran (Transfer).
     */
    public function uploadProof(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        OrderService::expireOverdueOrders();
        $order->refresh();

        if (! $order->isTransfer() || ! in_array($order->status, [
            Order::STATUS_PENDING_PAYMENT,
            Order::STATUS_PAYMENT_REJECTED,
        ], true)) {
            return back()->with('error', 'Pesanan ini tidak berada pada status menunggu pembayaran.');
        }

        $validated = $request->validate([
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'proof_file.required' => 'Pilih file bukti pembayaran terlebih dahulu.',
            'proof_file.mimes' => 'Format bukti harus JPG, JPEG, PNG, atau PDF.',
            'proof_file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $payment = $order->payment;

        if (! $payment) {
            return back()->with('error', 'Pesanan ini tidak memiliki data pembayaran.');
        }

        $file = $validated['proof_file'];
        $path = $file->store('payment-proofs', 'local');

        try {
            DB::transaction(function () use ($request, $order, $payment, $file, $path) {
                if ($payment->proof_file && Storage::disk('local')->exists($payment->proof_file)) {
                    Storage::disk('local')->delete($payment->proof_file);
                }

                $payment->update([
                    'proof_file' => $path,
                    'proof_original_name' => $file->getClientOriginalName(),
                    'proof_mime_type' => $file->getClientMimeType(),
                    'proof_size' => $file->getSize(),
                    'status' => Payment::STATUS_WAITING_VERIFICATION,
                    'rejection_reason' => null,
                    'paid_at' => now(),
                ]);

                OrderService::transition(
                    $order,
                    Order::STATUS_PAYMENT_REVIEW,
                    'Pembeli mengunggah bukti pembayaran.',
                    $request->user()->id
                );
            });
        } catch (\RuntimeException $e) {
            // Transaksi gagal — hapus file yang baru disimpan
            Storage::disk('local')->delete($path);

            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi admin.');
    }

    /**
     * Lihat file bukti pembayaran (hanya pemilik pesanan).
     */
    public function proof(Request $request, Order $order): SymfonyResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        $payment = $order->payment;

        if (! $payment || ! $payment->proof_file) {
            abort(404, 'Bukti pembayaran tidak ditemukan.');
        }

        $path = $payment->proof_file;

        // Coba disk privat dulu, fallback ke disk public untuk file lama
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path, $payment->proof_original_name);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path, $payment->proof_original_name);
        }

        abort(404, 'Bukti pembayaran tidak ditemukan.');
    }

    /**
     * Pembeli membatalkan pesanan (sebelum diproses).
     */
    public function received(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        try {
            DB::transaction(function () use ($order, $request) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if (! in_array($locked->status, [Order::STATUS_READY_FOR_PICKUP, Order::STATUS_READY_FOR_DELIVERY], true)) {
                    throw new \RuntimeException('Pesanan belum siap diterima atau statusnya sudah berubah. Silakan muat ulang halaman.');
                }
                OrderService::transition($locked, Order::STATUS_COMPLETED,
                    'Pembeli mengonfirmasi pesanan sudah diterima.', $request->user()->id, ['completed_at' => now()]);
            });
        } catch (\RuntimeException $exception) {
            return back()->with('error', 'Pesanan belum siap diterima atau statusnya sudah berubah. Silakan muat ulang halaman.');
        }

        return back()->with('success', 'Terima kasih! Pesanan ditandai sudah diterima.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        OrderService::expireOverdueOrders();
        $order->refresh();

        // Pesanan yang belum dikonfirmasi dapat dibatalkan langsung.
        if (! in_array($order->status, [
            Order::STATUS_AWAITING_CONFIRMATION,
            Order::STATUS_PENDING_PAYMENT,
            Order::STATUS_PAYMENT_REJECTED,
            Order::STATUS_PAYMENT_REVIEW,
        ], true)) {
            return back()->with('error', 'Pesanan yang sudah diproses tidak dapat dibatalkan langsung. Silakan ajukan pembatalan.');
        }

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:300'],
        ]);

        try {
            OrderService::transition(
                $order,
                Order::STATUS_CANCELLED,
                $validated['cancellation_reason'] ?? 'Dibatalkan oleh pembeli.',
                $request->user()->id,
                [
                    'cancelled_at' => now(),
                    'cancellation_reason' => $validated['cancellation_reason'] ?? 'Dibatalkan oleh pembeli.',
                ]
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pesanan berhasil dibatalkan.');
    }

    /**
     * Pembeli mengajukan pembatalan untuk pesanan yang sudah diproses
     * (confirmed, processing, ready_for_pickup, ready_for_delivery).
     * Alasan wajib (min 5, max 300 karakter). Status menjadi cancellation_requested.
     */
    public function requestCancellation(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        OrderService::expireOverdueOrders();
        $order->refresh();

        // Pembeli bisa ajukan pembatalan hanya dari status:
        // confirmed, processing, ready_for_pickup, ready_for_delivery
        if (! in_array($order->status, [
            Order::STATUS_CONFIRMED,
            Order::STATUS_PROCESSING,
            Order::STATUS_READY_FOR_PICKUP,
            Order::STATUS_READY_FOR_DELIVERY,
        ], true)) {
            return back()->with('error', 'Pesanan pada status ini tidak dapat diajukan pembatalan.');
        }

        $validated = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:300'],
        ], [
            'cancellation_reason.required' => 'Alasan pembatalan wajib diisi.',
            'cancellation_reason.min' => 'Alasan minimal 5 karakter.',
        ]);

        try {
            OrderService::transition(
                $order,
                Order::STATUS_CANCELLATION_REQUESTED,
                $validated['cancellation_reason'],
                $request->user()->id,
                [
                    'status_before_cancellation' => $order->status,
                    'cancellation_reason' => $validated['cancellation_reason'],
                ]
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan pembatalan dikirim. Menunggu keputusan admin.');
    }
}
