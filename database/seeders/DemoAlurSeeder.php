<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Sto;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data awal untuk mencoba alur order → HD. Akun sengaja memakai email contoh
 * dan password yang sama agar mudah dipakai saat pengembangan.
 */
class DemoAlurSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('Rahasia123!');

        $this->call(StoSeeder::class);

        $ktm = Sto::where('kode', 'KTM')->firstOrFail();
        $pkl = Sto::where('kode', 'PKL')->firstOrFail();

        User::updateOrCreate(
            ['email' => 'admin@kantor.test'],
            ['name' => 'Admin Kantor', 'peran' => 'admin', 'aktif' => true, 'password' => $password],
        );

        User::updateOrCreate(
            ['email' => 'hd@kantor.test'],
            ['name' => 'Tim HD PSB', 'peran' => 'hd_psb', 'aktif' => true, 'password' => $password],
        );

        User::updateOrCreate(
            ['email' => 'hd.daman@kantor.test'],
            ['name' => 'Tim HD DAMAN', 'peran' => 'hd_daman', 'aktif' => true, 'password' => $password],
        );

        User::updateOrCreate(
            ['email' => 'hd.logic@kantor.test'],
            ['name' => 'Tim HD Logic', 'peran' => 'hd_psb', 'aktif' => true, 'password' => $password],
        );

        $bayu = User::updateOrCreate(
            ['email' => 'bayu@kantor.test'],
            ['name' => 'Bayu Setiawan', 'peran' => 'teknisi', 'aktif' => true, 'password' => $password],
        );

        $nadia = User::updateOrCreate(
            ['email' => 'nadia@kantor.test'],
            ['name' => 'Nadia Puspita', 'peran' => 'teknisi', 'aktif' => true, 'password' => $password],
        );

        $teknisiBayu = Technician::updateOrCreate(
            ['kode' => 'CREW-01'],
            [
                'user_id' => $bayu->id,
                'nama' => 'Bayu Setiawan',
                'wilayah' => 'Kebumen · KTM/BTG',
                'telepon' => '+62 812-1100-2211',
                'status' => 'bertugas',
                'rating' => 4.8,
            ],
        );
        $teknisiBayu->stos()->syncWithoutDetaching([$ktm->id => ['utama' => true]]);

        $teknisiNadia = Technician::updateOrCreate(
            ['kode' => 'CREW-02'],
            [
                'user_id' => $nadia->id,
                'nama' => 'Nadia Puspita',
                'wilayah' => 'Pekalongan · PKL/TEG',
                'telepon' => '+62 813-2211-3300',
                'status' => 'bertugas',
                'rating' => 4.9,
            ],
        );
        $teknisiNadia->stos()->syncWithoutDetaching([$pkl->id => ['utama' => true]]);

        $orders = [
            [
                'wonum' => 'WO-DEMO-001',
                'technician_id' => $teknisiBayu->id,
                'sto_id' => $ktm->id,
                'customer_name' => 'DARSO',
                'package_name' => 'INDIHOME 30 Mbps',
                'sc_order' => 'AOk4261125110835293951001',
                'odp' => 'ODP-KTM-FL/027',
                'tahap' => 'terkirim',
                'sumber' => 'Data monitoring',
            ],
            [
                'wonum' => 'WO-DEMO-002',
                'technician_id' => $teknisiBayu->id,
                'sto_id' => $ktm->id,
                'customer_name' => 'DEWI RATNA YULI ASTUTI',
                'package_name' => 'INDIHOME 50 Mbps',
                'sc_order' => 'AOk4261125110835293951002',
                'odp' => 'ODP-KTM-FL/031',
                'tahap' => 'pengerjaan',
                'sumber' => 'Data monitoring',
            ],
            [
                'wonum' => 'WO-DEMO-003',
                'technician_id' => $teknisiNadia->id,
                'sto_id' => $pkl->id,
                'customer_name' => 'SUKIRNO',
                'package_name' => 'INDIHOME 20 Mbps',
                'sc_order' => 'AOk4261125110835293951003',
                'odp' => 'ODP-PKL-FA/012',
                'tahap' => 'berangkat',
                'sumber' => 'Data monitoring',
            ],
        ];

        foreach ($orders as $data) {
            $order = Order::updateOrCreate(['wonum' => $data['wonum']], $data);

            if ($data['tahap'] === 'pengerjaan') {
                $urutan = ['terkirim', 'diterima', 'berangkat', 'pengerjaan'];
                foreach ($urutan as $langkah) {
                    $order->steps()->firstOrCreate(
                        ['step' => $langkah],
                        ['terjadi_at' => now()->subMinutes((count($urutan) - array_search($langkah, $urutan, true)) * 20)],
                    );
                }
                $order->update(['diterima_at' => now()->subHour()]);
            }
        }
    }
}
