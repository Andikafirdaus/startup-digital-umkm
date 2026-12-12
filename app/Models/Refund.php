<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    const STATUS_REQUESTED = 'requested';

    const STATUS_APPROVED = 'approved';

    const STATUS_REJECTED = 'rejected';

    const STATUS_COMPLETED = 'completed';

    const TRANSITIONS = [
        self::STATUS_REQUESTED => [self::STATUS_APPROVED, self::STATUS_REJECTED],
        self::STATUS_APPROVED => [self::STATUS_COMPLETED],
        self::STATUS_REJECTED => [],
        self::STATUS_COMPLETED => [],
    ];

    protected $fillable = [
        'order_id', 'payment_id', 'user_id', 'amount', 'reason', 'bank_name',
        'account_name', 'account_number', 'status', 'admin_note', 'proof_path',
        'requested_at', 'processed_at', 'completed_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'requested_at' => 'datetime',
        'processed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_REQUESTED => 'Menunggu ditinjau',
            self::STATUS_APPROVED => 'Disetujui, menunggu transfer',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_COMPLETED => 'Selesai (dana sudah dikirim)',
            default => 'Status tidak dikenal',
        };
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
