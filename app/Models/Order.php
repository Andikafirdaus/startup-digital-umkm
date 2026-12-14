<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    // -------------------------------------------------------------------------
    // Konstanta Status Pesanan
    // -------------------------------------------------------------------------

    const STATUS_AWAITING_CONFIRMATION = 'awaiting_confirmation';

    const STATUS_PENDING_PAYMENT = 'pending_payment';

    const STATUS_PAYMENT_REVIEW = 'payment_review';

    const STATUS_PAYMENT_VERIFIED = 'payment_verified';

    const STATUS_CONFIRMED = 'confirmed';

    const STATUS_PROCESSING = 'processing';

    const STATUS_READY_FOR_PICKUP = 'ready_for_pickup';

    const STATUS_READY_FOR_DELIVERY = 'ready_for_delivery';

    const STATUS_COMPLETED = 'completed';

    const STATUS_CANCELLATION_REQUESTED = 'cancellation_requested';

    const STATUS_CANCELLED = 'cancelled';

    const STATUS_PAYMENT_REJECTED = 'payment_rejected';

    const STATUS_EXPIRED = 'expired';

    /**
     * Aturan perpindahan status yang diizinkan.
     * Kunci: status dari, Nilai: array status ke mana yang diizinkan.
     * Status terminal (completed, cancelled, expired) tidak punya transisi keluar.
     */
    const TRANSITIONS = [
        self::STATUS_AWAITING_CONFIRMATION => [self::STATUS_CONFIRMED, self::STATUS_CANCELLED, self::STATUS_EXPIRED],
        self::STATUS_PENDING_PAYMENT => [self::STATUS_PAYMENT_REVIEW, self::STATUS_CANCELLED, self::STATUS_EXPIRED],
        self::STATUS_PAYMENT_REVIEW => [self::STATUS_CONFIRMED, self::STATUS_PAYMENT_REJECTED, self::STATUS_CANCELLED],
        self::STATUS_PAYMENT_REJECTED => [self::STATUS_PAYMENT_REVIEW, self::STATUS_CANCELLED, self::STATUS_EXPIRED],
        self::STATUS_PAYMENT_VERIFIED => [self::STATUS_CONFIRMED, self::STATUS_PROCESSING],
        self::STATUS_CONFIRMED => [self::STATUS_PROCESSING, self::STATUS_CANCELLATION_REQUESTED, self::STATUS_CANCELLED],
        self::STATUS_PROCESSING => [self::STATUS_READY_FOR_PICKUP, self::STATUS_READY_FOR_DELIVERY, self::STATUS_CANCELLATION_REQUESTED, self::STATUS_CANCELLED],
        self::STATUS_READY_FOR_PICKUP => [self::STATUS_COMPLETED, self::STATUS_CANCELLATION_REQUESTED, self::STATUS_CANCELLED],
        self::STATUS_READY_FOR_DELIVERY => [self::STATUS_COMPLETED, self::STATUS_CANCELLATION_REQUESTED, self::STATUS_CANCELLED],
        self::STATUS_CANCELLATION_REQUESTED => [
            self::STATUS_CANCELLED,
            // Kembali ke status sebelumnya saat admin menolak pengajuan batal
            self::STATUS_CONFIRMED,
            self::STATUS_PROCESSING,
            self::STATUS_READY_FOR_PICKUP,
            self::STATUS_READY_FOR_DELIVERY,
        ],
        // Status terminal: tidak ada transisi keluar
        self::STATUS_COMPLETED => [],
        self::STATUS_CANCELLED => [],
        self::STATUS_EXPIRED => [],
    ];

    /**
     * Cek apakah perpindahan dari status saat ini ke $to diizinkan.
     */
    public function canForwardToUmkm(): bool
    {
        return in_array($this->status, [self::STATUS_CONFIRMED, self::STATUS_PROCESSING, self::STATUS_READY_FOR_PICKUP, self::STATUS_READY_FOR_DELIVERY], true);
    }

    public function wasCancelledByAdmin(): bool
    {
        return $this->status === self::STATUS_CANCELLED && $this->statusHistories()
            ->where('status', self::STATUS_CANCELLED)->where('note', 'like', 'Dibatalkan admin: %')->exists();
    }

    public function canTransitionTo(string $to): bool
    {
        $allowed = self::TRANSITIONS[$this->status] ?? [];

        return in_array($to, $allowed, true);
    }

    // Konstanta Metode Pengambilan
    const DELIVERY_METHOD_DELIVERY = 'delivery';

    const DELIVERY_METHOD_PICKUP = 'pickup';

    // Konstanta Metode Pembayaran
    const PAYMENT_METHOD_TRANSFER = 'transfer';

    const PAYMENT_METHOD_COD = 'cod';

    // -------------------------------------------------------------------------
    // Mass Assignment
    // -------------------------------------------------------------------------

    protected $fillable = [
        'user_id',
        'umkm_id',
        'order_number',
        'subtotal',
        'delivery_method',
        'shipping_zone_id',
        'distance',
        'delivery_latitude',
        'delivery_longitude',
        'shipping_cost',
        'recipient_name',
        'recipient_phone',
        'delivery_address',
        'payment_method',
        'payment_deadline',
        'status',
        'status_before_cancellation',
        'cancellation_reason',
        'admin_note',
        'notes',
        'forwarded_at',
        'confirmed_at',
        'completed_at',
        'cancelled_at',
        'settlement_id',
    ];

    // -------------------------------------------------------------------------
    // Casts
    // -------------------------------------------------------------------------

    protected $casts = [
        'subtotal' => 'integer',
        'distance' => 'decimal:1',
        'shipping_cost' => 'integer',
        'payment_deadline' => 'datetime',
        'forwarded_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------------

    /**
     * Hitung total akhir pesanan (subtotal + ongkir).
     * Total dihitung saat dibutuhkan, tidak disimpan sebagai kolom terpisah.
     */
    public function getTotal(): int
    {
        return $this->subtotal + $this->shipping_cost;
    }

    /**
     * Cek apakah pesanan menggunakan delivery.
     */
    public function isDelivery(): bool
    {
        return $this->delivery_method === self::DELIVERY_METHOD_DELIVERY;
    }

    /**
     * Cek apakah pesanan menggunakan pickup.
     */
    public function isPickup(): bool
    {
        return $this->delivery_method === self::DELIVERY_METHOD_PICKUP;
    }

    /**
     * Cek apakah pembayaran melalui transfer.
     */
    public function isTransfer(): bool
    {
        return $this->payment_method === self::PAYMENT_METHOD_TRANSFER;
    }

    /**
     * Cek apakah pembayaran melalui COD.
     */
    public function isCod(): bool
    {
        return $this->payment_method === self::PAYMENT_METHOD_COD;
    }

    /**
     * Cek apakah pesanan sudah kedaluwarsa (transfer lewat 24 jam).
     */
    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED;
    }

    // -------------------------------------------------------------------------
    // Relasi
    // -------------------------------------------------------------------------

    /**
     * Pesanan dimiliki oleh satu user (pembeli).
     */
    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class);
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(UmkmSettlement::class, 'settlement_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pesanan berada di satu zona pengiriman (nullable untuk pickup).
     */
    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class);
    }

    /**
     * Pesanan memiliki banyak item.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Pesanan memiliki satu pembayaran.
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * Pesanan memiliki banyak riwayat perubahan status.
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function refundIneligibilityReason(): ?string
    {
        if (! $this->payment || ! in_array($this->payment->status, [Payment::STATUS_VERIFIED, Payment::STATUS_COD_RECEIVED], true)) {
            return 'Pengembalian dana belum dapat diajukan karena pembayaran belum diterima atau diverifikasi.';
        }
        if ($this->refunds()->whereIn('status', [Refund::STATUS_REQUESTED, Refund::STATUS_APPROVED, Refund::STATUS_COMPLETED])->exists()) {
            return 'Pesanan ini sudah memiliki pengajuan pengembalian dana. Silakan lihat statusnya.';
        }
        if ($this->status === self::STATUS_CANCELLED) {
            return null;
        }
        if ($this->status !== self::STATUS_COMPLETED || ! $this->completed_at) {
            return 'Pengembalian dana hanya dapat diajukan untuk pesanan yang dibatalkan atau sudah selesai.';
        }
        if (now()->greaterThan($this->completed_at->copy()->addDays((int) config('topleslokal.refund_window_days', 3)))) {
            return 'Batas waktu pengajuan pengembalian dana sudah berakhir.';
        }

        return null;
    }

    public function canRequestRefund(): bool
    {
        return $this->refundIneligibilityReason() === null;
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }
}
