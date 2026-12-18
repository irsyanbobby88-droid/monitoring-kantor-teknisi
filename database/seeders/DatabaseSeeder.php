<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Isi database awal. Data demo lapangan dipakai untuk memperagakan tab
     * Performance, HD, dan Profil; seeder itu idempoten sehingga aman
     * dijalankan ulang pada database yang sudah berisi.
     */
    public function run(): void
    {
        $this->call(DemoLapanganSeeder::class);
    }
}
