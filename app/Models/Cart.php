<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    // -------------------------------------------------------------------------
    // Mass Assignment
    // -------------------------------------------------------------------------

    protected $fillable = [
        'user_id',
    ];

    // -------------------------------------------------------------------------
    // Relasi
    // -------------------------------------------------------------------------

    /**
     * Keranjang dimiliki oleh satu user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Keranjang memiliki banyak item.
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    // -------------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------------

    /**
     * Hitung total harga semua item di keranjang.
     */
    public function getTotal(): int
    {
        return $this->items->sum(fn (CartItem $item) => $item->price * $item->quantity);
    }

    /**
     * Hitung jumlah total item (quantity) di keranjang.
     */
    public function getTotalQuantity(): int
    {
        return $this->items->sum('quantity');
    }
}
