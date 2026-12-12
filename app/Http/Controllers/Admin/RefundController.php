<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Refund;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RefundController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', '');
        if (! is_string($status) || ($status !== '' && ! array_key_exists($status, Refund::TRANSITIONS))) {
            $status = '';
        }
        $refunds = Refund::with(['order', 'user'])->when($status !== '', fn ($query) => $query->where('status', $status))->latest()->paginate(15)->withQueryString();

        return view('admin.refunds.index', compact('refunds', 'status'));
    }

    public function show(Refund $refund): View
    {
        $refund->load(['order', 'user']);

        return view('admin.refunds.show', compact('refund'));
    }

    public function update(Request $request, Refund $refund): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject,complete'],
            'admin_note' => ['required_if:decision,reject', 'nullable', 'string', 'max:500'],
            'proof_file' => ['required_if:decision,complete', 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'decision.required' => 'Pilih tindakan pengembalian dana.',
            'decision.in' => 'Pilihan tindakan tidak tersedia.',
            'admin_note.required_if' => 'Mohon isi alasan penolakan agar pembeli memahaminya.',
            'admin_note.string' => 'Catatan admin harus berupa teks.',
            'admin_note.max' => 'Catatan admin maksimal 500 karakter.',
            'proof_file.required_if' => 'Pilih bukti transfer pengembalian dana terlebih dahulu.',
            'proof_file.file' => 'Bukti transfer harus berupa berkas.',
            'proof_file.mimes' => 'Bukti transfer harus JPG, JPEG, PNG, atau PDF.',
            'proof_file.max' => 'Ukuran bukti transfer maksimal 5 MB.',
            'proof_file.uploaded' => 'Bukti transfer gagal diunggah. Silakan coba lagi dengan berkas maksimal 5 MB.',
        ]);
        $to = match ($data['decision']) {
            'approve' => Refund::STATUS_APPROVED,
            'reject' => Refund::STATUS_REJECTED,
            'complete' => Refund::STATUS_COMPLETED,
        };
        RefundService::transition($refund, $to, $request->user()->id, $data['admin_note'] ?? null, $request->file('proof_file'));

        return back()->with('success', 'Pengembalian dana diperbarui: '.Refund::statusLabel($to).'.');
    }
}
