<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
     * Daftar pesanan admin + tab filter status.
     */
    public function index(Request $request): View
    {
        OrderService::expireOverdueOrders();

        $tab = $request->query('tab', 'all');

        $filteredQuery = Order::with(['user', 'items', 'payment', 'shippingZone'])
            ->latest();
        if ($tab === 'pending_payment') {
            $filteredQuery->where('status', Order::STATUS_PENDING_PAYMENT);
        } elseif ($tab === 'awaiting_verification') {
            $filteredQuery->whereIn('status', [
                Order::STATUS_PAYMENT_REVIEW,
                Order::STATUS_PAYMENT_REJECTED,
            ]);
        } elseif ($tab === 'processing') {
            $filteredQuery->whereIn('status', [
                Order::STATUS_PROCESSING,
                Order::STATUS_CONFIRMED,
                Order::STATUS_PAYMENT_VERIFIED,
            ]);
        } elseif ($tab === 'shipped') {
            $filteredQuery->whereIn('status', [
                Order::STATUS_READY_FOR_PICKUP,
                Order::STATUS_READY_FOR_DELIVERY,
            ]);
        } elseif ($tab === 'finished') {
            $filteredQuery->whereIn('status', [
                Order::STATUS_COMPLETED,
                Order::STATUS_CANCELLED,
                Order::STATUS_EXPIRED,
            ]);
        }

        $orders = $filteredQuery->paginate(15)->withQueryString();

        $counts = [
            'all'                    => $query->count(),
            'pending_payment'        => Order::where('status', Order::STATUS_PENDING_PAYMENT)->count(),
            'awaiting_verification'  => Order::whereIn('status', [Order::STATUS_PAYMENT_REVIEW, Order::STATUS_PAYMENT_REJECTED])->count(),
            'processing'             => Order::whereIn('status', [Order::STATUS_PROCESSING, Order::STATUS_CONFIRMED, Order::STATUS_PAYMENT_VERIFIED])->count(),
            'shipped'                => Order::whereIn('status', [Order::STATUS_READY_FOR_PICKUP, Order::STATUS_READY_FOR_DELIVERY])->count(),
            'finished'               => Order::whereIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED, Order::STATUS_EXPIRED])->count(),
        ];

        return view('admin.orders.index', compact('orders', 'tab', 'counts'));
    }

    /**
     * Detail pesanan & form ubah status (admin).
     */
    public function show(Order $order): View
    {
        $order->load(['user', 'items.product', 'payment', 'shippingZone', 'statusHistories.changedBy']);

        return view('admin.orders.show', compact('order'));
    }

    /**
     * Verifikasi bukti bayar (setujui / tolak).
     */
    public function updatePayment(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'decision'         => ['required', 'in:verify,reject'],
            'rejection_reason' => ['nullable', 'string', 'max:300'],
            'admin_note'       => ['nullable', 'string', 'max:300'],
        ]);

        $action = $validated['decision'];
        $payment = $order->payment;

        if (! $payment) {
            return back()->with('error', 'Pesanan ini tidak memiliki data pembayaran.');
        }

        if ($action === 'verify') {
            if (! $payment->isWaitingVerification()) {
                return back()->with('error', 'Bukti pembayaran tidak dalam status menunggu verifikasi.');
            }

            DB::transaction(function () use ($request, $order, $payment) {
                $fromStatus = $order->status;

                $payment->update([
                    'status'      => Payment::STATUS_VERIFIED,
                    'verified_at' => now(),
                    'verified_by' => $request->user()->id,
                ]);

                $order->update([
                    'status'     => Order::STATUS_CONFIRMED,
                    'confirmed_at' => now(),
                    'admin_note' => $validated['admin_note'] ?? $order->admin_note,
                ]);

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => Order::STATUS_CONFIRMED,
                    'note' => 'Pembayaran diverifikasi oleh admin.' . ($validated['admin_note'] ?? ''),
                    'changed_by' => $request->user()->id,
                ]);
            });

            return redirect()->route('admin.orders.show', $order)->with('success', 'Pembayaran berhasil diverifikasi. Pesanan berstatus Dikonfirmasi.');
        }

        // Reject
        DB::transaction(function () use ($request, $order, $payment, $validated) {
            $fromStatus = $order->status;

            $payment->update([
                'status'           => Payment::STATUS_REJECTED,
                'rejection_reason' => $validated['rejection_reason'] ?? 'Tidak sesuai.',
            ]);

            $order->update([
                'status' => Order::STATUS_PAYMENT_REJECTED,
            ]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => Order::STATUS_PAYMENT_REJECTED,
                'note'       => 'Pembayaran ditolak: ' . ($validated['rejection_reason'] ?? 'Tidak sesuai.'),
                'changed_by' => $request->user()->id,
            ]);
        });

        return redirect()->route('admin.orders.show', $order)->with('success', 'Pembayaran ditolak. Pembeli dapat mengunggah ulang bukti.');
    }

    /**
     * Ubah status pesanan (Proses, Siap Dikirim/Ambil, Dikirim, Selesai, atau Tolak Pengajuan Batal).
     */
    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'new_status' => ['required', 'in:processing,ready_for_delivery,completed,cancellation_requested'],
        ]);

        $newStatus = match ($validated['new_status']) {
            'processing'           => Order::STATUS_PROCESSING,
            'ready_for_delivery'   => $order->isPickup() ? Order::STATUS_READY_FOR_PICKUP : Order::STATUS_READY_FOR_DELIVERY,
            'completed'            => Order::STATUS_COMPLETED,
            'cancellation_requested' => Order::STATUS_CANCELLATION_REQUESTED,
        };

        DB::transaction(function () use ($request, $order, $newStatus) {
            $fromStatus = $order->status;

            $order->update([
                'status'       => $newStatus,
                'completed_at' => $newStatus === Order::STATUS_COMPLETED ? now() : $order->completed_at,
            ]);

            $noteMap = [
                Order::STATUS_PROCESSING          => 'Pesanan sedang diproses / kudapan disiapkan.',
                Order::STATUS_READY_FOR_PICKUP    => 'Pesanan siap diambil.',
                Order::STATUS_READY_FOR_DELIVERY  => 'Pesanan siap dikirim / sedang diantar.',
                Order::STATUS_COMPLETED           => 'Pesanan selesai (barang diterima / COD diterima).',
                Order::STATUS_CANCELLATION_REQUESTED => 'Pengajuan batal dari pembeli menunggu keputusan admin.',
            ];

            OrderStatusHistory::create([
                'order_id'    => $order->id,
                'status'      => $newStatus,
                'note'        => $noteMap[$newStatus] ?? 'Status diperbarui admin.',
                'changed_by'  => $request->user()->id,
            ]);
        });

        $msg = match ($newStatus) {
            Order::STATUS_PROCESSING          => 'Pesanan diproses.',
            Order::STATUS_READY_FOR_PICKUP    => 'Pesanan ditandai siap diambil.',
            Order::STATUS_READY_FOR_DELIVERY  => 'Pesanan ditandai siap dikirim / sedang diantar.',
            Order::STATUS_COMPLETED           => 'Pesanan selesai.',
            Order::STATUS_CANCELLATION_REQUESTED => 'Pengajuan batal disetujui, menunggu konfirmasi akhir.',
            default                            => 'Status pesanan diperbarui.',
        };

        return redirect()->route('admin.orders.show', $order)->with('success', $msg);
    }
}
