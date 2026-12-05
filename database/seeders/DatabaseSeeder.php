<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            MasterDataSeeder::class,
        ]);

        // Contoh transaksi hanya untuk pengembangan lokal, jangan sampai
        // masuk ke database produksi.
        if (app()->environment('local')) {
            $this->call(DemoTransactionSeeder::class);
        }
    }
}
