<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    // -------------------------------------------------------------------------
    // Mass Assignment
    // -------------------------------------------------------------------------

    protected $fillable = [
        'order_id',
        'product_id',
        'base_price',
        'product_name', // Snapshot nama produk
        'price',        // Snapshot harga saat pesanan dibuat
        'quantity',
        'subtotal',     // price * quantity
    ];

    // -------------------------------------------------------------------------
    // Casts
    // -------------------------------------------------------------------------

    protected $casts = [
        'price'    => 'integer',
        'base_price' => 'integer',
        'quantity' => 'integer',
        'subtotal' => 'integer',
    ];

    // -------------------------------------------------------------------------
    // Relasi
    // -------------------------------------------------------------------------

    /**
     * Item milik satu pesanan.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Item merujuk ke satu produk (untuk link ke halaman produk jika masih aktif).
     * Nama dan harga sudah disimpan sebagai snapshot, sehingga data historis aman.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
