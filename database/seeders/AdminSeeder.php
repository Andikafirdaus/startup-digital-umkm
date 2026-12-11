<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Seeder idempoten: aman dijalankan berulang kali.
     * Menggunakan firstOrCreate agar tidak membuat duplikasi.
     * Role diisi dengan forceFill() karena 'role' tidak ada di $fillable User.
     */
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@topleslokal.test'],
            [
                'name'              => 'Admin Toples Lokal',
                'password'          => Hash::make('admin123dummy'), // Ganti saat production
                'email_verified_at' => now(),
                'phone'             => null, // TBD: nomor WhatsApp usaha belum ditentukan
                'address'           => null, // TBD: alamat usaha belum ditentukan
            ]
        );

        // forceFill dipakai karena 'role' tidak ada di $fillable
        // untuk mencegah mass assignment biasa mengubah role
        if ($admin->role !== User::ROLE_ADMIN) {
            $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        }

        $this->command->info('Admin seeded: admin@topleslokal.test');
    }
}
