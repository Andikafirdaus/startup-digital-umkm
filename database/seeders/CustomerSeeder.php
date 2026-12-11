<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CustomerSeeder extends Seeder
{
    /**
     * Seeder idempoten: aman dijalankan berulang kali.
     * Membuat 1 akun customer dummy untuk pengujian.
     */
    public function run(): void
    {
        $customer = User::firstOrCreate(
            ['email' => 'pembeli@topleslokal.test'],
            [
                'name'              => 'Budi Santoso (Dummy)',
                'password'          => Hash::make('pembeli123dummy'),
                'email_verified_at' => now(),
                'phone'             => '08100000000', // Nomor dummy, bukan nomor asli
                'address'           => 'Jl. Contoh No. 1, Kota Dummy (Data Uji)', // Dummy
            ]
        );

        // Pastikan role tetap customer (bukan admin)
        if ($customer->role !== User::ROLE_CUSTOMER) {
            $customer->forceFill(['role' => User::ROLE_CUSTOMER])->save();
        }

        $this->command->info('Customer seeded: pembeli@topleslokal.test');
    }
}
