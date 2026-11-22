<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // -------------------------------------------------------------------------
    // Konstanta Role
    // -------------------------------------------------------------------------

    const ROLE_CUSTOMER = 'customer';
    const ROLE_ADMIN    = 'admin';

    // -------------------------------------------------------------------------
    // Mass Assignment
    // Kolom 'role' SENGAJA tidak dimasukkan $fillable untuk mencegah eskalasi
    // privilege melalui mass assignment. Gunakan forceFill() atau update langsung.
    // -------------------------------------------------------------------------

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        // 'role' => JANGAN ditambahkan di sini
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // -------------------------------------------------------------------------
    // Casts
    // -------------------------------------------------------------------------

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // -------------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------------

    /**
     * Cek apakah user adalah admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Cek apakah user adalah customer.
     */
    public function isCustomer(): bool
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    // -------------------------------------------------------------------------
    // Relasi
    // -------------------------------------------------------------------------

    /**
     * Satu user memiliki satu keranjang belanja.
     */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /**
     * Satu user memiliki banyak pesanan.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Pembayaran yang diverifikasi oleh user ini (sebagai admin).
     */
    public function verifiedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'verified_by');
    }

    /**
     * Riwayat status yang diubah oleh user ini.
     */
    public function orderStatusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'changed_by');
    }
}
