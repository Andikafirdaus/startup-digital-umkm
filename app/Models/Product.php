<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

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
        'umkm_id',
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
        'base_price',
    ];

    // -------------------------------------------------------------------------
    // Casts
    // -------------------------------------------------------------------------

    protected $casts = [
        'price'          => 'integer',
        'base_price' => 'integer',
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
     * Hanya nama dan daerah dari relasi UMKM; null bila belum ada UMKM.
     */
    public function umkmDisplay(): ?string
    {
        return $this->umkm ? 'Dari '.$this->umkm->name.' - '.$this->umkm->region : null;
    }

    public static function sellingPrice(int $basePrice, float $percent = 10): int
    {
        // Persen disimpan dengan dua angka desimal; hitung dalam bilangan bulat.
        $basisPoints = (int) round(max(0, $percent) * 100);
        $numerator = $basePrice * (10000 + $basisPoints);

        return max($basePrice, intdiv($numerator + 4999999, 5000000) * 500);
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
    public function scopePurchasable(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->whereHas('umkm', fn ($q) => $q->active());
    }

    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class);
    }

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
