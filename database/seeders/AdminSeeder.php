<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Seeder idempoten: aman dijalankan berulang kali.
     * Email dan password diambil dari env; jika password kosong, dibuat acak.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admintopleslokal@gmail.com');

        $password = env('ADMIN_PASSWORD');
        if (empty($password)) {
            $password = Str::random(20);
            if ($this->command !== null) {
                $this->command->warn(
                    "Admin password (generated, shown once - save it now):\n  $password"
                );
            }
        }

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name'              => 'Admin Toples Lokal',
                'password'          => Hash::make($password),
                'email_verified_at' => now(),
                'phone'             => null,
                'address'           => null,
            ]
        );

        // forceFill karena 'role' tidak ada di $fillable
        if ($admin->role !== User::ROLE_ADMIN) {
            $admin->forceFill(['role' => User::ROLE_ADMIN])->save();
        }

        if ($this->command !== null) {
            $this->command->info("Admin seeded: $email");
        }
    }
}
