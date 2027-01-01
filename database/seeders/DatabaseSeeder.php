<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PeranSeeder::class,
            DataAwalSeeder::class,
            ProyekSeeder::class,
            MediaTanamSiapPakaiSeeder::class,
        ]);

        // Kode produk dari data awal dirapikan (q1, p15, … → AT-PT-NEEM, …)
        \App\Support\KodeProduk::rapikan();
    }
}
