<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UmkmSettlement extends Model
{
    protected $fillable = [
        'umkm_id', 'amount', 'direction', 'orders_count', 'total_sales', 'total_umkm_share',
        'total_admin_income', 'period_start', 'period_end', 'note', 'settled_by', 'settled_at',
    ];

    protected $casts = [
        'amount' => 'integer', 'orders_count' => 'integer', 'total_sales' => 'integer',
        'total_umkm_share' => 'integer', 'total_admin_income' => 'integer',
        'period_start' => 'date', 'period_end' => 'date', 'settled_at' => 'datetime',
    ];

    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'settlement_id');
    }
}
