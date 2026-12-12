<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Refund;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RefundService
{
    public static function request(Order $order, int $userId, array $data): Refund
    {
        return DB::transaction(function () use ($order, $userId, $data) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedOrder->user_id === $userId, 403);
            $payment = $lockedOrder->payment()->lockForUpdate()->first();
            $lockedOrder->setRelation('payment', $payment);
            if ($reason = $lockedOrder->refundIneligibilityReason()) {
                throw ValidationException::withMessages(['refund' => $reason]);
            }
            $refund = $lockedOrder->refunds()->create([
                'payment_id' => $payment->id,
                'user_id' => $userId,
                'amount' => $lockedOrder->getTotal(),
                'reason' => $data['reason'],
                'bank_name' => $data['bank_name'],
                'account_name' => $data['account_name'],
                'account_number' => $data['account_number'],
                'status' => Refund::STATUS_REQUESTED,
                'requested_at' => now(),
            ]);
            self::history($lockedOrder, 'Pengembalian dana diajukan', $userId);

            return $refund;
        });
    }

    public static function transition(Refund $refund, string $to, int $userId, ?string $note = null, ?UploadedFile $proof = null): void
    {
        $path = null;
        try {
            DB::transaction(function () use ($refund, $to, $userId, $note, $proof, &$path) {
                $order = Order::whereKey($refund->order_id)->lockForUpdate()->firstOrFail();
                $locked = Refund::whereKey($refund->id)->lockForUpdate()->firstOrFail();
                if (! in_array($to, Refund::TRANSITIONS[$locked->status] ?? [], true)) {
                    throw ValidationException::withMessages(['refund' => 'Tindakan ini tidak sesuai dengan status pengembalian dana. Silakan muat ulang halaman.']);
                }
                if ($to === Refund::STATUS_REJECTED && ! filled($note)) {
                    throw ValidationException::withMessages(['admin_note' => 'Mohon isi alasan penolakan.']);
                }
                $updates = ['status' => $to, 'admin_note' => $note ?? $locked->admin_note, 'processed_at' => now()];
                if ($to === Refund::STATUS_COMPLETED) {
                    if (! $proof) {
                        throw ValidationException::withMessages(['proof_file' => 'Pilih bukti transfer pengembalian dana.']);
                    }
                    $path = $proof->store('refund-proofs', 'local');
                    if (! $path) {
                        throw ValidationException::withMessages(['proof_file' => 'Bukti transfer belum berhasil disimpan. Silakan coba lagi.']);
                    }
                    $updates['proof_path'] = $path;
                    $updates['completed_at'] = now();
                }
                $locked->update($updates);
                $action = match ($to) {
                    Refund::STATUS_APPROVED => 'disetujui',
                    Refund::STATUS_REJECTED => 'ditolak',
                    Refund::STATUS_COMPLETED => 'selesai',
                };
                self::history($order, 'Pengembalian dana '.$action.($note ? ': '.$note : ''), $userId);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    private static function history(Order $order, string $note, int $userId): void
    {
        $order->statusHistories()->create(['status' => $order->status, 'note' => $note, 'changed_by' => $userId]);
    }
}
