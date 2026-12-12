<?php

/**
 * Konfigurasi global untuk website Toples Lokal.
 * Semua nilai TBD (belum ditentukan) menggunakan placeholder yang jelas.
 * Ambil dari env() agar mudah diganti tanpa mengubah kode.
 * Jangan memasukkan data rahasia di sini.
 */
return [
    'cod_confirmation_hours' => 24,
    'refund_window_days' => 3,

    /*
    |--------------------------------------------------------------------------
    | Informasi Usaha
    |--------------------------------------------------------------------------
    */

    'name' => env('TOPLESLOKAL_NAME', 'Toples Lokal'),
    'tagline' => env('TOPLESLOKAL_TAGLINE', 'Kudapan Lokal, Pengalaman Digital'),

    /*
    |--------------------------------------------------------------------------
    | Kontak (TBD: nomor dan alamat asli belum ditentukan)
    |--------------------------------------------------------------------------
    */

    // TBD: nomor WhatsApp usaha belum ditentukan — gunakan format 62xxx (tanpa +)
    'whatsapp' => env('TOPLESLOKAL_WHATSAPP', '6280000000000'), // TBD

    // TBD: alamat usaha dan detail lokasi pickup belum ditentukan
    'address' => env('TOPLESLOKAL_ADDRESS', 'Kecamatan Pontang dan sekitarnya'), // TBD
    'store_latitude' => env('TOPLESLOKAL_STORE_LATITUDE'), // Nilai dari panel admin mengoverride env.
    'store_longitude' => env('TOPLESLOKAL_STORE_LONGITUDE'),
    'store_settings_from_database' => env('TOPLESLOKAL_STORE_SETTINGS_FROM_DATABASE', true),

    /*
    |--------------------------------------------------------------------------
    | Layanan
    |--------------------------------------------------------------------------
    */

    'delivery_note' => 'Tersedia layanan antar (delivery) ke area tertentu.',
    'pickup_note' => 'Ambil langsung di tempat tanpa ongkir.',

];
