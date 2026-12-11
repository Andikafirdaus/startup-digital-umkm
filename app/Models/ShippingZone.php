<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    // -------------------------------------------------------------------------
    // Mass Assignment
    // -------------------------------------------------------------------------

    protected $fillable = [
        'name',
        'min_distance',
        'max_distance',
        'shipping_cost',
        'is_active',
    ];

    // -------------------------------------------------------------------------
    // Casts
    // -------------------------------------------------------------------------

    protected $casts = [
        'min_distance'  => 'decimal:1',
        'max_distance'  => 'decimal:1',
        'shipping_cost' => 'integer',
        'is_active'     => 'boolean',
    ];

    // -------------------------------------------------------------------------
    // Relasi
    // -------------------------------------------------------------------------

    /**
     * Zona ini dipakai oleh banyak pesanan.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isApplicable(float $distanceKm): bool
    {
        return $distanceKm >= (float) $this->min_distance
            && $distanceKm <= (float) $this->max_distance;
    }
}
