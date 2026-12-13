<?php

namespace Database\Factories;

use App\Models\Umkm;
use Illuminate\Database\Eloquent\Factories\Factory;

class UmkmFactory extends Factory
{
    protected $model = Umkm::class;

    public function definition(): array
    {
        return [
            'name' => 'Dapur '.fake()->unique()->numerify('#####'),
            'region' => 'Pontang', 'address' => 'Jalan UMKM untuk pengujian',
            'latitude' => -6.1, 'longitude' => 106.1, 'whatsapp' => '081234567890',
            'email' => null, 'bank_name' => null, 'account_name' => null,
            'account_number' => null, 'is_active' => true,
        ];
    }
}
