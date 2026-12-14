<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class StoreSetting extends Model
{
    protected $fillable = ['address', 'latitude', 'longitude', 'whatsapp_number', 'markup_percent',
        'payment_bank_name', 'payment_account_name', 'payment_account_number', 'payment_qris_path'];

    protected $casts = [
        'markup_percent' => 'decimal:2',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    /**
     * Normalisasi nomor HP Indonesia menjadi format WhatsApp (62...).
     *
     * Membersihkan non-digit, lalu mengubah awalan 0 menjadi 62.
     * Mengembalikan null jika format tidak valid (harus 9-15 digit setelah
     * normalisasi dan diawali 62), agar pemanggil bisa memilih fallback.
     */
    public static function normalizePhoneForWhatsapp(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        $length = strlen($digits);

        if ($length < 9 || $length > 15 || ! str_starts_with($digits, '62')) {
            return null;
        }

        return $digits;
    }

    /** Persentase harga jual, aman sebelum pengaturan tersedia. */
    public static function markupPercent(): float
    {
        try {
            if (! Schema::hasTable('store_settings') || ! Schema::hasColumn('store_settings', 'markup_percent')) {
                return 10;
            }

            return (float) (static::query()->value('markup_percent') ?? 10);
        } catch (\Throwable) {
            return 10;
        }
    }

    public static function whatsappNumber(): string
    {
        $fallback = (string) config('topleslokal.whatsapp', '6280000000000');

        try {
            if (! Schema::hasTable('store_settings') || ! Schema::hasColumn('store_settings', 'whatsapp_number')) {
                return $fallback;
            }

            $number = static::query()->value('whatsapp_number');
        } catch (\Throwable) {
            return $fallback;
        }

        $normalized = static::normalizePhoneForWhatsapp($number ? (string) $number : null);

        return $normalized ?? $fallback;
    }
}
