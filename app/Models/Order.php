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

    const STATUS_PENDING_PAYMENT        = 'pending_payment';
    const STATUS_PAYMENT_REVIEW         = 'payment_review';
    const STATUS_PAYMENT_VERIFIED       = 'payment_verified';
    const STATUS_CONFIRMED              = 'confirmed';
    const STATUS_PROCESSING             = 'processing';
    const STATUS_READY_FOR_PICKUP       = 'ready_for_pickup';
    const STATUS_READY_FOR_DELIVERY     = 'ready_for_delivery';
    const STATUS_COMPLETED              = 'completed';
    const STATUS_CANCELLATION_REQUESTED = 'cancellation_requested';
    const STATUS_CANCELLED              = 'cancelled';
    const STATUS_PAYMENT_REJECTED       = 'payment_rejected';
    const STATUS_EXPIRED                = 'expired';

    // Konstanta Metode Pengambilan
    const DELIVERY_METHOD_DELIVERY = 'delivery';
    const DELIVERY_METHOD_PICKUP   = 'pickup';

    // Konstanta Metode Pembayaran
    const PAYMENT_METHOD_TRANSFER = 'transfer';
    const PAYMENT_METHOD_COD      = 'cod';

    // -------------------------------------------------------------------------
    // Mass Assignment
    // -------------------------------------------------------------------------

    protected $fillable = [
        'user_id',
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
        'cancellation_reason',
        'admin_note',
        'notes',
        'confirmed_at',
        'completed_at',
        'cancelled_at',
    ];

    // -------------------------------------------------------------------------
    // Casts
    // -------------------------------------------------------------------------

    protected $casts = [
        'subtotal'         => 'integer',
        'distance'         => 'decimal:1',
        'shipping_cost'    => 'integer',
        'payment_deadline' => 'datetime',
        'confirmed_at'     => 'datetime',
        'completed_at'     => 'datetime',
        'cancelled_at'     => 'datetime',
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
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }
}
