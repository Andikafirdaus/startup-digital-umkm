<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * Daftar riwayat pesanan milik pembeli.
     */
    public function index(Request $request): View
    {
        OrderService::expireOverdueOrders();

        $orders = Order::with(['items', 'payment', 'shippingZone'])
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
        $order->load(['items.product', 'payment', 'shippingZone', 'statusHistories.changedBy']);

        return view('orders.show', compact('order'));
    }

    /**
     * Upload bukti pembayaran (Transfer / QRIS).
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
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
        ], [
            'proof_file.required' => 'Pilih file bukti pembayaran terlebih dahulu.',
            'proof_file.mimes'    => 'Format bukti harus JPG, PNG, WEBP, atau PDF.',
            'proof_file.max'      => 'Ukuran file maksimal 3 MB.',
        ]);

        $file = $validated['proof_file'];
        $path = $file->store('payment-proofs', 'public');

        DB::transaction(function () use ($request, $order, $file, $path) {
            $fromStatus = $order->status;
            $payment = $order->payment;

            if ($payment && $payment->proof_file && Storage::disk('public')->exists($payment->proof_file)) {
                Storage::disk('public')->delete($payment->proof_file);
            }

            $payment->update([
                'proof_file'          => $path,
                'proof_original_name' => $file->getClientOriginalName(),
                'proof_mime_type'     => $file->getClientMimeType(),
                'proof_size'          => $file->getSize(),
                'status'              => Payment::STATUS_WAITING_VERIFICATION,
                'rejection_reason'    => null,
                'paid_at'             => now(),
            ]);

            $order->update([
                'status' => Order::STATUS_PAYMENT_REVIEW,
            ]);

            OrderStatusHistory::create([
                'order_id'    => $order->id,
                'status'      => Order::STATUS_PAYMENT_REVIEW,
                'note'        => 'Pembeli mengunggah bukti pembayaran.',
                'changed_by'  => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi admin.');
    }

    /**
     * Pembeli membatalkan pesanan (sebelum diproses).
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        if (! in_array($order->status, [
            Order::STATUS_PENDING_PAYMENT,
            Order::STATUS_PAYMENT_REJECTED,
            Order::STATUS_PAYMENT_REVIEW,
        ], true)) {
            return back()->with('error', 'Pesanan yang sudah diproses tidak dapat dibatalkan langsung.');
        }

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:300'],
        ]);

        DB::transaction(function () use ($request, $order, $validated) {
            $fromStatus = $order->status;

            foreach ($order->items as $item) {
                if ($item->product && $item->product->isStock()) {
                    $item->product->increment('stock', $item->quantity);
                }
            }

            $order->update([
                'status'              => Order::STATUS_CANCELLED,
                'cancelled_at'        => now(),
                'cancellation_reason' => $validated['cancellation_reason'] ?? 'Dibatalkan oleh pembeli.',
            ]);

            OrderStatusHistory::create([
                'order_id'    => $order->id,
                'status'      => Order::STATUS_CANCELLED,
                'note'        => $validated['cancellation_reason'] ?? 'Dibatalkan oleh pembeli.',
                'changed_by'  => $request->user()->id,
            ]);
        });

        return back()->with('success', 'Pesanan berhasil dibatalkan.');
    }
}
