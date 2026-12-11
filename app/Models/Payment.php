<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    // -------------------------------------------------------------------------
    // Konstanta Status Pembayaran
    // -------------------------------------------------------------------------

    const STATUS_PENDING              = 'pending';
    const STATUS_WAITING_VERIFICATION = 'waiting_verification';
    const STATUS_VERIFIED             = 'verified';
    const STATUS_REJECTED             = 'rejected';
    const STATUS_EXPIRED              = 'expired';
    const STATUS_COD_PENDING          = 'cod_pending';
    const STATUS_COD_RECEIVED         = 'cod_received';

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
        'amount'      => 'integer',
        'proof_size'  => 'integer',
        'paid_at'     => 'datetime',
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
