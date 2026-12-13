<?php

namespace Tests;

use App\Models\Umkm;

trait CreatesUmkm
{
    private function createUmkm(array $attributes = []): Umkm
    {
        return Umkm::factory()->create($attributes);
    }
}
