<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Sto;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Teknisi dummy dengan wilayah sesuai Workzone yang ada di Data monitoring.
 * Jumlah teknisi mengikuti banyaknya order per Workzone, dan tiap teknisi
 * ditautkan ke STO Workzone tersebut sebagai sektor utamanya.
 */
class TeknisiDummySeeder extends Seeder
{
    private const NAMA = [
        'Rizky Pratama', 'Dedi Kurniawan', 'Agus Setiawan', 'Fajar Nugroho', 'Hendra Wijaya',
        'Yoga Saputra', 'Arif Hidayat', 'Wahyu Hidayat', 'Eko Purnomo', 'Andi Prasetyo',
        'Bima Ramadan', 'Slamet Riyadi', 'Joko Susilo', 'Rudi Hartono', 'Taufik Hidayat',
        'Dian Kurniati', 'Siti Aminah', 'Rina Wulandari', 'Putri Anggraini', 'Maya Sari',
        'Novi Rahmawati', 'Dewi Lestari', 'Ayu Permata', 'Fitri Handayani', 'Intan Puspita',
        'Rahmat Hidayat', 'Ilham Maulana', 'Fikri Alfian', 'Galih Permana', 'Ajie Santoso',
    ];

    private const STATUS = ['bertugas', 'standby', 'bertugas', 'offline'];

    public function run(): void
    {
        $workzone = Order::query()
            ->whereNotNull('sto_id')
            ->selectRaw('sto_id, count(*) as jumlah')
            ->groupBy('sto_id')
            ->orderByDesc('jumlah')
            ->pluck('jumlah', 'sto_id');

        $nomorNama = 0;
        $nomorTelepon = 0;

        foreach ($workzone as $stoId => $jumlah) {
            $sto = Sto::find($stoId);
            if (! $sto) continue;

            $butuh = $jumlah >= 600 ? 3 : ($jumlah >= 300 ? 2 : 1);
            $wilayah = $sto->nama !== $sto->kode ? "{$sto->nama} - {$sto->kode}" : $sto->kode;

            for ($i = 1; $i <= $butuh; $i++) {
                $nama = self::NAMA[$nomorNama % count(self::NAMA)];
                $nomorNama++;

                $telepon = '0812-'.str_pad((string) (1000 + $nomorTelepon++), 4, '0', STR_PAD_LEFT).'-'.str_pad((string) (2000 + $nomorTelepon), 4, '0', STR_PAD_LEFT);

                $kode = "TKS-{$sto->kode}-{$i}";

                // Tiap teknisi dummy diberi akun login agar order yang di-assign
                // bisa dikerjakan lewat aplikasi lapangan.
                $akun = User::updateOrCreate(
                    ['email' => strtolower($kode).'@kantor.test'],
                    [
                        'name' => $nama,
                        'peran' => 'teknisi',
                        'aktif' => true,
                        'password' => Hash::make('Rahasia123!'),
                        'email_verified_at' => now(),
                    ],
                );

                $teknisi = Technician::updateOrCreate(
                    ['kode' => $kode],
                    [
                        'user_id' => $akun->id,
                        'nama' => $nama,
                        'wilayah' => $wilayah,
                        'telepon' => $telepon,
                        'status' => self::STATUS[$nomorNama % count(self::STATUS)],
                        'rating' => 4.2 + (($nomorNama * 3) % 8) / 10,
                        'catatan' => 'Teknisi dummy sesuai Workzone Data monitoring.',
                    ],
                );

                $teknisi->stos()->sync([$sto->id => ['utama' => true]]);
            }
        }
    }
}
