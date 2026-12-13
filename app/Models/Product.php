<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    // -------------------------------------------------------------------------
    // Konstanta Sales Type
    // -------------------------------------------------------------------------

    const SALES_TYPE_STOCK    = 'stock';
    const SALES_TYPE_PREORDER = 'preorder';

    // -------------------------------------------------------------------------
    // Mass Assignment
    // -------------------------------------------------------------------------

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'image',
        'sales_type',
        'stock',
        'preorder_duration', // TBD: batas maksimal preorder belum ditentukan
        'is_best_seller',
        'is_recommended',
        'is_active',
        'umkm_name',
        'umkm_origin',
    ];

    // -------------------------------------------------------------------------
    // Casts
    // -------------------------------------------------------------------------

    protected $casts = [
        'price'          => 'integer',
        'stock'          => 'integer',
        'is_best_seller' => 'boolean',
        'is_recommended' => 'boolean',
        'is_active'      => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------------

    /**
     * Cek apakah produk adalah tipe stok.
     */
    public function isStock(): bool
    {
        return $this->sales_type === self::SALES_TYPE_STOCK;
    }

    /**
     * Cek apakah produk adalah tipe preorder.
     */
    public function isPreorder(): bool
    {
        return $this->sales_type === self::SALES_TYPE_PREORDER;
    }

    /**
     * Teks asal UMKM untuk ditampilkan, misalnya "Dari Bu Tini - Lebak".
     * Hanya bagian yang terisi yang ikut. Kembalikan null jika keduanya kosong.
     */
    public function umkmDisplay(): ?string
    {
        $parts = [];
        if (! empty(trim((string) $this->umkm_name))) {
            $parts[] = trim((string) $this->umkm_name);
        }
        if (! empty(trim((string) $this->umkm_origin))) {
            $parts[] = trim((string) $this->umkm_origin);
        }
        if ($parts === []) {
            return null;
        }

        return 'Dari ' . implode(' - ', $parts);
    }

    /**
     * Cek apakah stok tersedia (hanya relevan untuk sales_type stock).
     */
    public function hasStock(int $quantity = 1): bool
    {
        if ($this->isPreorder()) {
            return true; // Preorder selalu "tersedia"
        }

        return $this->stock !== null && $this->stock >= $quantity;
    }

    // -------------------------------------------------------------------------
    // Relasi
    // -------------------------------------------------------------------------

    /**
     * Produk termasuk dalam satu kategori.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Produk dapat berada di banyak item keranjang.
     */
    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Produk dapat muncul di banyak item pesanan (snapshot).
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
