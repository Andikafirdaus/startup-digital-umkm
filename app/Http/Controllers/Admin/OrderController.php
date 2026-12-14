<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
     * Daftar pesanan admin + tab filter status.
     */
    public function index(Request $request): View
    {
        OrderService::expireOverdueOrders();

        $tab = $request->query('tab', 'all');

        $filteredQuery = Order::with(['user', 'items', 'payment', 'shippingZone', 'umkm'])
            ->latest();
        if ($tab === 'pending_payment') {
            $filteredQuery->where('status', Order::STATUS_PENDING_PAYMENT);
        } elseif ($tab === 'awaiting_verification') {
            $filteredQuery->whereIn('status', [
                Order::STATUS_AWAITING_CONFIRMATION,
                Order::STATUS_PAYMENT_REVIEW,
                Order::STATUS_PAYMENT_REJECTED,
            ]);
        } elseif ($tab === 'cancellation_requested') {
            $filteredQuery->where('status', Order::STATUS_CANCELLATION_REQUESTED);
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

        if ($request->filled('umkm_id')) {
            $filteredQuery->where('umkm_id', $request->umkm_id);
        }

        $orders = $filteredQuery->paginate(15)->withQueryString();

        $counts = [
            'all' => Order::count(),
            'cancellation_requested' => Order::where('status', Order::STATUS_CANCELLATION_REQUESTED)->count(),
            'pending_payment' => Order::where('status', Order::STATUS_PENDING_PAYMENT)->count(),
            'awaiting_verification' => Order::whereIn('status', [Order::STATUS_AWAITING_CONFIRMATION, Order::STATUS_PAYMENT_REVIEW, Order::STATUS_PAYMENT_REJECTED])->count(),
            'processing' => Order::whereIn('status', [Order::STATUS_PROCESSING, Order::STATUS_CONFIRMED, Order::STATUS_PAYMENT_VERIFIED])->count(),
            'shipped' => Order::whereIn('status', [Order::STATUS_READY_FOR_PICKUP, Order::STATUS_READY_FOR_DELIVERY])->count(),
            'finished' => Order::whereIn('status', [Order::STATUS_COMPLETED, Order::STATUS_CANCELLED, Order::STATUS_EXPIRED])->count(),
        ];

        return view('admin.orders.index', ['orders' => $orders, 'tab' => $tab, 'counts' => $counts, 'umkms' => \App\Models\Umkm::orderBy('name')->get(['id', 'name'])]);
    }

    /**
     * Detail pesanan & form ubah status (admin).
     */
    public function show(Order $order): View
    {
        $order->load(['user', 'items.product', 'payment', 'shippingZone', 'statusHistories.changedBy', 'umkm']);

        return view('admin.orders.show', compact('order'));
    }

    public function codConfirmation(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:confirm,reject'],
            'cancellation_reason' => ['required_if:decision,reject', 'nullable', 'string', 'min:5', 'max:300'],
        ], [
            'decision.required' => 'Pilih konfirmasi atau tolak pesanan.',
            'decision.in' => 'Pilihan tindakan tidak tersedia.',
            'cancellation_reason.required_if' => 'Mohon isi alasan penolakan pesanan.',
            'cancellation_reason.min' => 'Alasan penolakan minimal 5 karakter.',
            'cancellation_reason.max' => 'Alasan penolakan maksimal 300 karakter.',
        ]);

        OrderService::expireOverdueOrders();
        $order->refresh();
        if (! $order->isCod() || $order->status !== Order::STATUS_AWAITING_CONFIRMATION) {
            return back()->with('error', 'Pesanan ini tidak sedang menunggu konfirmasi admin.');
        }

        $confirm = $validated['decision'] === 'confirm';
        $reason = $validated['cancellation_reason'] ?? null;
        try {
            OrderService::transition(
                $order,
                $confirm ? Order::STATUS_CONFIRMED : Order::STATUS_CANCELLED,
                $confirm ? 'Pesanan bayar di tempat dikonfirmasi admin.' : 'Pesanan ditolak admin: '.$reason,
                $request->user()->id,
                $confirm ? ['confirmed_at' => now()] : ['cancelled_at' => now(), 'cancellation_reason' => $reason]
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', 'Pesanan sudah berubah. Silakan muat ulang halaman.');
        }

        return back()->with('success', $confirm ? 'Pesanan dikonfirmasi. Kudapan dapat mulai diproses.' : 'Pesanan ditolak. Stok sudah dikembalikan.');
    }

    /**
     * Verifikasi bukti bayar (setujui / tolak).
     */
    public function updatePayment(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:verify,reject'],
            'rejection_reason' => ['nullable', 'string', 'max:300'],
            'admin_note' => ['nullable', 'string', 'max:300'],
        ]);

        $action = $validated['decision'];
        $payment = $order->payment;

        if (! $payment) {
            return back()->with('error', 'Pesanan ini tidak memiliki data pembayaran.');
        }

        // B3: verifikasi hanya jika order payment_review DAN payment waiting_verification
        if ($order->status !== Order::STATUS_PAYMENT_REVIEW) {
            return back()->with('error', 'Pesanan ini tidak dalam status menunggu verifikasi pembayaran.');
        }

        if (! $payment->isWaitingVerification()) {
            return back()->with('error', 'Bukti pembayaran tidak dalam status menunggu verifikasi.');
        }

        if ($action === 'verify') {
            try {
                DB::transaction(function () use ($request, $order, $payment) {
                    $payment->update([
                        'status' => Payment::STATUS_VERIFIED,
                        'verified_at' => now(),
                        'verified_by' => $request->user()->id,
                    ]);

                    OrderService::transition(
                        $order,
                        Order::STATUS_CONFIRMED,
                        'Pembayaran diverifikasi oleh admin.'.($validated['admin_note'] ?? ''),
                        $request->user()->id,
                        [
                            'confirmed_at' => now(),
                            'admin_note' => $validated['admin_note'] ?? $order->admin_note,
                        ]
                    );
                });

                return redirect()->route('admin.orders.show', $order)->with('success', 'Pembayaran berhasil diverifikasi. Pesanan berstatus Dikonfirmasi.');
            } catch (\RuntimeException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        // Reject
        try {
            DB::transaction(function () use ($request, $order, $payment, $validated) {
                $payment->update([
                    'status' => Payment::STATUS_REJECTED,
                    'rejection_reason' => $validated['rejection_reason'] ?? 'Tidak sesuai.',
                ]);

                OrderService::transition(
                    $order,
                    Order::STATUS_PAYMENT_REJECTED,
                    'Pembayaran ditolak: '.($validated['rejection_reason'] ?? 'Tidak sesuai.'),
                    $request->user()->id
                );
            });

            return redirect()->route('admin.orders.show', $order)->with('success', 'Pembayaran ditolak. Pembeli dapat mengunggah ulang bukti.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Ubah status pesanan (Proses, Siap Dikirim/Ambil, Selesai).
     * B4: hanya terima processing, ready_for_delivery (dipetakan ke ready_for_pickup bila pickup),
     *      dan completed. Validasi lewat canTransitionTo.
     */
    public function markForwarded(Request $request, Order $order): RedirectResponse
    {
        try {
            DB::transaction(function () use ($order) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if (! $locked->canForwardToUmkm() || ! $locked->umkm) {
                    throw new \RuntimeException('Pesanan belum dapat diteruskan atau statusnya sudah berubah.');
                }
                if (! $locked->forwarded_at) {
                    $locked->update(['forwarded_at' => now()]);
                }
            });
        } catch (\RuntimeException $exception) {
            return back()->with('error', 'Pesanan belum dapat diteruskan atau statusnya sudah berubah.');
        }

        return back()->with('success', 'Pesanan ditandai sudah diteruskan ke UMKM.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['cancellation_reason' => ['required', 'string', 'min:5', 'max:300']], [
            'cancellation_reason.required' => 'Alasan pembatalan wajib diisi.',
            'cancellation_reason.min' => 'Alasan pembatalan minimal 5 karakter.',
            'cancellation_reason.max' => 'Alasan pembatalan maksimal 300 karakter.',
        ]);
        try {
            DB::transaction(function () use ($order, $request, $data) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                if (! $locked->canForwardToUmkm()) {
                    throw new \RuntimeException('Pesanan pada status ini tidak dapat dibatalkan admin.');
                }
                $reason = $data['cancellation_reason'];
                OrderService::transition($locked, Order::STATUS_CANCELLED, 'Dibatalkan admin: '.$reason,
                    $request->user()->id, ['cancelled_at' => now(), 'cancellation_reason' => $reason, 'admin_note' => $reason]);
            });
        } catch (\RuntimeException $exception) {
            return back()->with('error', 'Pesanan tidak dapat dibatalkan pada status saat ini. Silakan muat ulang halaman.');
        }

        return back()->with('success', 'Pesanan dibatalkan. Stok sudah dikembalikan.');
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'new_status' => ['required', 'in:processing,ready_for_delivery,completed'],
        ]);

        $newStatus = match ($validated['new_status']) {
            'processing' => Order::STATUS_PROCESSING,
            'ready_for_delivery' => $order->isPickup() ? Order::STATUS_READY_FOR_PICKUP : Order::STATUS_READY_FOR_DELIVERY,
            'completed' => Order::STATUS_COMPLETED,
        };

        try {
            OrderService::transition(
                $order,
                $newStatus,
                match ($newStatus) {
                    Order::STATUS_PROCESSING => 'Pesanan sedang diproses / kudapan disiapkan.',
                    Order::STATUS_READY_FOR_PICKUP => 'Pesanan siap diambil.',
                    Order::STATUS_READY_FOR_DELIVERY => 'Pesanan siap dikirim / sedang diantar.',
                    Order::STATUS_COMPLETED => 'Pesanan selesai (barang diterima / COD diterima).',
                    default => 'Status diperbarui admin.',
                },
                $request->user()->id,
                [
                    'completed_at' => $newStatus === Order::STATUS_COMPLETED ? now() : $order->completed_at,
                ]
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $msg = match ($newStatus) {
            Order::STATUS_PROCESSING => 'Pesanan diproses.',
            Order::STATUS_READY_FOR_PICKUP => 'Pesanan ditandai siap diambil.',
            Order::STATUS_READY_FOR_DELIVERY => 'Pesanan ditandai siap dikirim / sedang diantar.',
            Order::STATUS_COMPLETED => 'Pesanan selesai.',
            default => 'Status pesanan diperbarui.',
        };

        return redirect()->route('admin.orders.show', $order)->with('success', $msg);
    }

    /**
     * Kelola pengajuan pembatalan pembeli: setujui atau tolak.
     * Route: POST /admin/orders/{order}/cancellation
     *
     * Setujui -> cancelled (stok dikembalikan, cancelled_at diisi)
     * Tolak   -> kembali ke status_before_cancellation (dengan admin_note opsional)
     */
    public function handleCancellation(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'admin_note' => ['nullable', 'string', 'max:300'],
        ]);

        if ($order->status !== Order::STATUS_CANCELLATION_REQUESTED) {
            return back()->with('error', 'Pesanan ini tidak dalam status pengajuan pembatalan.');
        }

        $action = $validated['decision'];

        if ($action === 'approve') {
            try {
                $adminNote = $validated['admin_note'] ?? null;
                OrderService::transition(
                    $order,
                    Order::STATUS_CANCELLED,
                    'Pengajuan pembatalan disetujui admin.'.($adminNote ? ' '.$adminNote : ''),
                    $request->user()->id,
                    [
                        'cancelled_at' => now(),
                        'admin_note' => $adminNote ?? $order->admin_note,
                    ]
                );
            } catch (\RuntimeException $e) {
                return back()->with('error', $e->getMessage());
            }

            return redirect()->route('admin.orders.show', $order)->with('success', 'Pembatalan disetujui. Pesanan dibatalkan dan stok dikembalikan.');
        }

        // Reject: kembali ke status sebelumnya
        $previousStatus = $order->status_before_cancellation;

        if (! $previousStatus) {
            return back()->with('error', 'Status sebelumnya tidak ditemukan. Tidak dapat menolak pembatalan.');
        }

        $adminNote = $validated['admin_note'] ?? null;
        try {
            OrderService::transition(
                $order,
                $previousStatus,
                'Pengajuan pembatalan ditolak admin'.($adminNote ? ': '.$adminNote : '').'.',
                $request->user()->id,
                [
                    'status_before_cancellation' => null,
                    'cancellation_reason' => null,
                    'admin_note' => $adminNote ?? $order->admin_note,
                ]
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Pembatalan ditolak. Pesanan kembali ke status '.OrderService::statusLabel($previousStatus).'.');
    }

    /**
     * Lihat file bukti pembayaran (hanya admin, via route middleware admin).
     */
    public function proof(Order $order): SymfonyResponse
    {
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
}
