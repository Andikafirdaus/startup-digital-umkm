<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    // -------------------------------------------------------------------------
    // Konstanta Status Pembayaran
    // -------------------------------------------------------------------------

    const STATUS_PENDING = 'pending';

    const STATUS_WAITING_VERIFICATION = 'waiting_verification';

    const STATUS_VERIFIED = 'verified';

    const STATUS_REJECTED = 'rejected';

    const STATUS_EXPIRED = 'expired';

    const STATUS_COD_PENDING = 'cod_pending';

    const STATUS_COD_RECEIVED = 'cod_received';

    const STATUS_CANCELLED = 'cancelled';

    // -------------------------------------------------------------------------
    // Mass Assignment
    // -------------------------------------------------------------------------

    protected $fillable = [
        'order_id',
        'payment_method',
        'amount',
        'proof_file',
        'proof_original_name',
        'proof_mime_type',
        'proof_size',
        'status',
        'rejection_reason',
        'paid_at',
        'verified_at',
        'verified_by',
    ];

    // -------------------------------------------------------------------------
    // Casts
    // -------------------------------------------------------------------------

    protected $casts = [
        'amount' => 'integer',
        'proof_size' => 'integer',
        'paid_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------------

    /**
     * Cek apakah pembayaran sudah diverifikasi.
     */
    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }

    /**
     * Cek apakah pembayaran menunggu verifikasi admin.
     */
    public function isWaitingVerification(): bool
    {
        return $this->status === self::STATUS_WAITING_VERIFICATION;
    }

    /**
     * Label status pembayaran dalam Bahasa Indonesia.
     */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_PENDING => 'Menunggu',
            self::STATUS_WAITING_VERIFICATION => 'Menunggu Verifikasi',
            self::STATUS_VERIFIED => 'Terverifikasi',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            self::STATUS_COD_PENDING => 'COD Menunggu',
            self::STATUS_COD_RECEIVED => 'COD Diterima',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    // -------------------------------------------------------------------------
    // Relasi
    // -------------------------------------------------------------------------

    /**
     * Pembayaran milik satu pesanan.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Admin yang memverifikasi pembayaran ini.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Alias untuk kompatibilitas view.
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
