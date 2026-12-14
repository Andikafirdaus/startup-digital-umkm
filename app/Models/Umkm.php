<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Umkm extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    protected $fillable = [
        'name', 'region', 'address', 'latitude', 'longitude', 'whatsapp', 'email',
        'bank_name', 'account_name', 'account_number', 'is_active',
    ];

    protected $hidden = ['bank_name', 'account_name', 'account_number'];

    protected $casts = ['latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'is_active' => 'boolean'];

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(UmkmSettlement::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function whatsappNumber(): ?string
    {
        return StoreSetting::normalizePhoneForWhatsapp($this->whatsapp);
    }
}
