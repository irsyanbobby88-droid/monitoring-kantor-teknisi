<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Daftar STO/Workzone mengikuti data Workzone di Data monitoring.
// Kode ini yang dipilih teknisi dan dipakai order, jadi harus unik dan stabil.
class StoSeeder extends Seeder
{
    public const DAFTAR = [
        'ADW' => 'Adiwerna',
        'BDY' => 'Bandar Sedayu',
        'BKA' => 'Bulakamba',
        'BLU' => 'Balapulang',
        'BMU' => 'Bumiayu',
        'BRB' => 'Brebes',
        'BTG' => 'Batang',
        'CMA' => 'Comal',
        'KDW' => 'Kedungwuni',
        'KJE' => 'Kajen',
        'KTM' => 'Ketanggung Timur',
        'MGN' => 'Margadana',
        'PKL' => 'Pekalongan',
        'PML' => 'Pemalang',
        'RDD' => 'Randudongkal',
        'SBA' => 'Subah',
        'SLW' => 'Slawi',
        'TEG' => 'Tegal',
        'TTL' => 'Tanjung Tegal',
    ];

    public function run(): void
    {
        foreach (self::DAFTAR as $kode => $nama) {
            DB::table('stos')->updateOrInsert(
                ['kode' => $kode],
                ['nama' => $nama, 'created_at' => now(), 'updated_at' => now()],
            );
        }
    }
}
