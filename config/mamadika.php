<?php

/**
 * Konfigurasi global untuk website Mama Dika.
 * Semua nilai TBD (belum ditentukan) menggunakan placeholder yang jelas.
 * Ambil dari env() agar mudah diganti tanpa mengubah kode.
 * Jangan memasukkan data rahasia di sini.
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Informasi Usaha
    |--------------------------------------------------------------------------
    */

    'name'    => env('MAMADIKA_NAME', 'Mama Dika'),
    'tagline' => env('MAMADIKA_TAGLINE', 'Kue Tradisional Rumahan, Dibuat dengan Cinta'), // TBD: slogan asli belum ditentukan

    /*
    |--------------------------------------------------------------------------
    | Kontak (TBD: nomor dan alamat asli belum ditentukan)
    |--------------------------------------------------------------------------
    */

    // TBD: nomor WhatsApp usaha belum ditentukan — gunakan format 62xxx (tanpa +)
    'whatsapp' => env('MAMADIKA_WHATSAPP', '6280000000000'), // TBD

    // TBD: alamat usaha dan detail lokasi pickup belum ditentukan
    'address'  => env('MAMADIKA_ADDRESS', 'Alamat usaha belum ditentukan'), // TBD

    /*
    |--------------------------------------------------------------------------
    | Layanan
    |--------------------------------------------------------------------------
    */

    'delivery_note' => 'Tersedia layanan antar (delivery) ke area tertentu.',
    'pickup_note'   => 'Ambil langsung di tempat tanpa ongkir.',

];
