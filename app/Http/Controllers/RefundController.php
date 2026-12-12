<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Refund;
use App\Services\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class RefundController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'bank_name' => ['required', 'string', 'max:100'],
            'account_name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'string', 'regex:/\A[0-9]{5,30}\z/'],
        ], [
            'reason.required' => 'Mohon ceritakan alasan pengembalian dana.',
            'reason.min' => 'Alasan minimal 10 karakter agar admin dapat memahaminya.',
            'reason.max' => 'Alasan maksimal 500 karakter.',
            'bank_name.required' => 'Isi nama bank atau dompet digital tujuan.',
            'bank_name.max' => 'Nama bank atau dompet digital maksimal 100 karakter.',
            'account_name.required' => 'Isi nama pemilik rekening atau dompet digital.',
            'account_name.max' => 'Nama pemilik rekening maksimal 120 karakter.',
            'account_number.required' => 'Isi nomor rekening atau dompet digital tujuan.',
            'account_number.regex' => 'Nomor rekening harus berisi 5 sampai 30 angka, tanpa spasi atau tanda lain.',
            '*.string' => 'Mohon isi kolom ini dengan teks yang sesuai.',
        ]);
        RefundService::request($order, $request->user()->id, $data);

        return back()->with('success', 'Pengajuan pengembalian dana terkirim. Silakan tunggu keputusan admin.');
    }

    public function proof(Request $request, Refund $refund): Response
    {
        abort_unless($request->user()->isAdmin() || $refund->order->user_id === $request->user()->id, 403);
        abort_unless($refund->proof_path && Storage::disk('local')->exists($refund->proof_path), 404, 'Bukti transfer pengembalian dana belum tersedia.');

        return Storage::disk('local')->response($refund->proof_path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
