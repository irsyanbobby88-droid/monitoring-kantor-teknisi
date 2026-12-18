<?php

namespace Database\Seeders;

use App\Models\HdTicket;
use App\Models\HdTicketEvidence;
use App\Models\Order;
use App\Models\PerformanceTarget;
use App\Models\Sto;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh untuk memperagakan tiga tab lapangan: Performance, HD, dan
 * Profil. Semua baris dibuat dengan kunci alami (email, kode crew, wonum,
 * nomor tiket) lewat updateOrCreate, jadi seeder ini aman dijalankan berkali-
 * kali tanpa menggandakan data dan tanpa menghapus data lain.
 */
class DemoLapanganSeeder extends Seeder
{
    public function run(): void
    {
        $this->akun();
        $this->sto();
        $this->teknisi();
        $this->target();
        $this->orderSelesai();
        $this->orderBerjalan();
        $this->tiketHd();
    }

    /** Akun kantor dan dua crew lapangan dengan kata sandi demo yang sama. */
    private function akun(): void
    {
        $akun = [
            ['Rina Kartika', 'admin@kantor.test', 'admin'],
            ['Yoga Prasetya', 'hd@kantor.test', 'hd_psb'],
            ['Tim HD Logic', 'hd.logic@kantor.test', 'hd_psb'],
            ['Dwi Lestari', 'hd.daman@kantor.test', 'hd_daman'],
            ['Bayu Setiawan', 'bayu@kantor.test', 'teknisi'],
            ['Nadia Puspita', 'nadia@kantor.test', 'teknisi'],
        ];

        foreach ($akun as [$nama, $email, $peran]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $nama,
                    'peran' => $peran,
                    'aktif' => true,
                    'password' => Hash::make('Rahasia123!'),
                    'email_verified_at' => now(),
                ],
            );
        }
    }

    private function sto(): void
    {
        foreach ([
            'KTM' => 'Ketanggung Timur',
            'BTG' => 'Batang',
            'PKL' => 'Pekalongan',
            'KDW' => 'Kedungwuni',
        ] as $kode => $nama) {
            Sto::updateOrCreate(['kode' => $kode], ['nama' => $nama]);
        }
    }

    private function teknisi(): void
    {
        $bayu = Technician::updateOrCreate(
            ['kode' => 'CREW-01'],
            [
                'user_id' => User::where('email', 'bayu@kantor.test')->value('id'),
                'nama' => 'Bayu Setiawan',
                'wilayah' => 'Ketanggung Timur / Batang',
                'telepon' => '+62 812-1100-2211',
                'status' => 'bertugas',
                'rating' => 4.8,
                'catatan' => 'Pegang PSB dan gangguan ODP wilayah Kebumen.',
            ],
        );

        $nadia = Technician::updateOrCreate(
            ['kode' => 'CREW-02'],
            [
                'user_id' => User::where('email', 'nadia@kantor.test')->value('id'),
                'nama' => 'Nadia Puspita',
                'wilayah' => 'Pekalongan / Kedungwuni',
                'telepon' => '+62 813-2244-8877',
                'status' => 'standby',
                'rating' => 4.9,
                'catatan' => 'Cadangan revoke dan valins wilayah Pekalongan.',
            ],
        );

        $ktm = Sto::where('kode', 'KTM')->value('id');
        $btg = Sto::where('kode', 'BTG')->value('id');
        $pkl = Sto::where('kode', 'PKL')->value('id');
        $kdw = Sto::where('kode', 'KDW')->value('id');

        $bayu->stos()->syncWithoutDetaching([
            $ktm => ['utama' => true],
            $btg => ['utama' => false],
        ]);

        $nadia->stos()->syncWithoutDetaching([
            $pkl => ['utama' => true],
            $kdw => ['utama' => false],
        ]);
    }

    /** Target tim bulan berjalan; dipakai cincin capaian di tab Performance. */
    private function target(): void
    {
        PerformanceTarget::updateOrCreate(
            ['periode' => now()->format('Y-m')],
            [
                'target_wo' => 12,
                'target_tti_menit' => 45,
                'target_sla_persen' => 95,
                'target_tepat_waktu_persen' => 90,
            ],
        );
    }

    /**
     * Sepuluh order selesai bulan ini untuk CREW-01 (capaian 83% dari 12 WO)
     * dan tiga order selesai untuk CREW-02 agar akun keduanya tidak kosong.
     */
    private function orderSelesai(): void
    {
        $bayu = Technician::where('kode', 'CREW-01')->firstOrFail();
        $nadia = Technician::where('kode', 'CREW-02')->firstOrFail();
        $ktm = Sto::where('kode', 'KTM')->firstOrFail();
        $pkl = Sto::where('kode', 'PKL')->firstOrFail();

        $milikBayu = [
            ['WO-DEMO-011', 'SUMIYATI', 38, 13, 'ODP-KTM-011', 'SC-DEMO-1101'],
            ['WO-DEMO-012', 'WARSO', 42, 12, 'ODP-KTM-012', 'SC-DEMO-1201'],
            ['WO-DEMO-013', 'PARJIYEM', 40, 10, 'ODP-KTM-013', 'SC-DEMO-1301'],
            ['WO-DEMO-014', 'SUDARTO', 44, 9, 'ODP-KTM-014', 'SC-DEMO-1401'],
            ['WO-DEMO-015', 'NGATIMIN', 39, 8, 'ODP-KTM-015', 'SC-DEMO-1501'],
            ['WO-DEMO-016', 'TUMINAH', 41, 6, 'ODP-KTM-016', 'SC-DEMO-1601'],
            ['WO-DEMO-017', 'KASMI', 43, 5, 'ODP-KTM-017', 'SC-DEMO-1701'],
            ['WO-DEMO-018', 'SARMIN', 38, 3, 'ODP-KTM-018', 'SC-DEMO-1801'],
            ['WO-DEMO-019', 'WAGIMAN', 40, 2, 'ODP-KTM-019', 'SC-DEMO-1901'],
            ['WO-DEMO-020', 'SURATMI', 42, 1, 'ODP-KTM-020', 'SC-DEMO-2001'],
        ];

        foreach ($milikBayu as $urutan => [$wonum, $nama, $durasi, $hari, $odp, $sc]) {
            $this->orderSelesaiSatu($wonum, $nama, $durasi, $hari, $odp, $sc, $bayu, $ktm, -7.668 + $urutan * 0.004, 109.652 + $urutan * 0.003);
        }

        $milikNadia = [
            ['WO-DEMO-051', 'MUJIYATI', 46, 7, 'ODP-PKL-016', 'SC-DEMO-5101'],
            ['WO-DEMO-052', 'SLAMET RIYADI', 52, 4, 'ODP-PKL-017', 'SC-DEMO-5201'],
            ['WO-DEMO-053', 'RUKINAH', 44, 2, 'ODP-PKL-018', 'SC-DEMO-5301'],
        ];

        foreach ($milikNadia as $urutan => [$wonum, $nama, $durasi, $hari, $odp, $sc]) {
            $this->orderSelesaiSatu($wonum, $nama, $durasi, $hari, $odp, $sc, $nadia, $pkl, -6.888 + $urutan * 0.004, 109.675 + $urutan * 0.003);
        }
    }

    private function orderSelesaiSatu(
        string $wonum,
        string $nama,
        int $durasi,
        int $hari,
        string $odp,
        string $sc,
        Technician $teknisi,
        Sto $sto,
        float $lat,
        float $lng,
    ): void {
        $selesai = now()->subDays($hari)->setTime(8 + ($durasi % 7), 10 + ($durasi % 45));

        Order::updateOrCreate(
            ['wonum' => $wonum],
            [
                'sto_id' => $sto->id,
                'technician_id' => $teknisi->id,
                'customer_name' => $nama,
                'package_name' => 'INDIHOME 30 Mbps',
                'sc_order' => $sc,
                'service_num' => '1212'.$sto->kode.substr($wonum, -3),
                'tsel' => '0217'.substr($wonum, -4),
                'odp' => $odp,
                'lat_odp' => $lat,
                'lng_odp' => $lng,
                'sumber' => 'Data monitoring',
                'tahap' => 'selesai',
                'tanggal' => $selesai->copy()->subDay()->toDateString(),
                'status_date' => $selesai->copy()->subHour()->toDateString(),
                'durasi_tti' => $durasi,
                'diterima_at' => $selesai->copy()->subMinutes($durasi),
                'selesai_at' => $selesai,
            ],
        );

        // Daftar order diurutkan dari yang terakhir diperbarui. Order selesai
        // harus memakai waktu selesainya sendiri, bukan waktu seeder berjalan,
        // supaya pekerjaan yang masih berjalan tetap berada di atas.
        Order::where('wonum', $wonum)->update([
            'created_at' => $selesai->copy()->subMinutes($durasi + 90),
            'updated_at' => $selesai,
        ]);
    }

    /** Order yang masih berjalan, dasar tiket HD pada tab HD. */
    private function orderBerjalan(): void
    {
        $bayu = Technician::where('kode', 'CREW-01')->firstOrFail();
        $ktm = Sto::where('kode', 'KTM')->firstOrFail();

        $berjalan = [
            ['WO-DEMO-021', 'SUMARNO', 'pengerjaan', 'PSB', 'ODP-KTM-021', 'SC-DEMO-2101', -7.671, 109.664, 0],
            ['WO-DEMO-022', 'SITI AMINAH', 'pengerjaan', 'LOGIC', 'ODP-KTM-022', 'SC-DEMO-2201', -7.674, 109.669, 1],
            ['WO-DEMO-023', 'JUMADI', 'berangkat', null, 'ODP-KTM-023', 'SC-DEMO-2301', -7.663, 109.658, 0],
            ['WO-DEMO-024', 'TUGIMAN', 'pengerjaan', 'DAMAN', 'ODP-KTM-024', 'SC-DEMO-2401', -7.676, 109.671, 0],
            ['WO-DEMO-025', 'SAPARI', 'pengerjaan', 'PSB', 'ODP-KTM-025', 'SC-DEMO-2501', -7.669, 109.665, 0],
            ['WO-DEMO-026', 'SRI HARTATI', 'pengerjaan', 'PSB', 'ODP-KTM-026', 'SC-DEMO-2601', -7.672, 109.667, 0],
        ];

        foreach ($berjalan as [$wonum, $nama, $tahap, $hd, $odp, $sc, $lat, $lng, $hari]) {
            $diterima = now()->subDays($hari + 1)->setTime(9, 20);

            Order::updateOrCreate(
                ['wonum' => $wonum],
                [
                    'sto_id' => $ktm->id,
                    'technician_id' => $bayu->id,
                    'customer_name' => $nama,
                    'package_name' => 'INDIHOME 30 Mbps',
                    'sc_order' => $sc,
                    'service_num' => '1212KTM'.substr($wonum, -3),
                    'tsel' => '0217'.substr($wonum, -4),
                    'odp' => $odp,
                    'lat_odp' => $lat,
                    'lng_odp' => $lng,
                    'sumber' => 'Data monitoring',
                    'tahap' => $tahap,
                    'hd' => $hd,
                    'tanggal' => $diterima->toDateString(),
                    'status_date' => $diterima->toDateString(),
                    'diterima_at' => $diterima,
                ],
            );
        }
    }

    /**
     * Tiket dengan status berbeda supaya daftar HD memuat contoh tiket baru,
     * yang sedang dikerjakan, yang sudah selesai, dan yang dibatalkan. Tiga
     * tiket terakhir mengisi antrean HD DAMAN: satu permintaan langsung dari
     * teknisi, satu alihan PSB yang menunggu diambil, dan satu alihan PSB yang
     * sedang dikerjakan DAMAN.
     */
    private function tiketHd(): void
    {
        $bayu = Technician::where('kode', 'CREW-01')->firstOrFail();
        $operator = User::where('email', 'hd@kantor.test')->firstOrFail();
        $timDaman = User::where('email', 'hd.daman@kantor.test')->firstOrFail();
        $order = fn (string $wonum) => Order::where('wonum', $wonum)->firstOrFail();

        $psb = HdTicket::updateOrCreate(
            ['nomor' => 'TKT-PSB-DEMO-011'],
            [
                'hd' => 'PSB',
                'sc_order' => 'SC-DEMO-2101',
                'order_id' => $order('WO-DEMO-021')->id,
                'technician_id' => $bayu->id,
                'status' => 'terkirim',
                'data' => [
                    'scOrder' => 'SC-DEMO-2101',
                    'idValins' => 'VLN-DEMO-7712',
                    'order' => 'PSB',
                    'odp' => 'ODP-KTM-021',
                    'port' => '3/8',
                    'sisa' => '5',
                    'snOntBaru' => 'ZTEG-DEMO-0091',
                    'stbId' => 'STB-DEMO-4410',
                    'mitra' => 'PT Demo Net',
                    'teknisi' => 'Bayu Setiawan',
                    'crew' => 'CREW-01',
                    'bc' => '12',
                    'sclam' => '20',
                    'breket' => '4',
                    'otp' => '771204',
                    'precon' => 'PRC-8891',
                    'prekso' => 'OK',
                    't7' => 'OK',
                    'assTiang' => 'AMAN',
                ],
                'dikirim_at' => now()->subDays(2)->setTime(8, 14),
            ],
        );

        $this->bukti($psb, $bayu, [
            'odp-terbuka' => ['foto' => 'ODP terbuka di tiang depan rumah pelanggan', 'lat' => -7.6712, 'lng' => 109.6643, 'sumber' => 'exif'],
            'odp-tertutup' => ['foto' => 'ODP kembali tertutup rapat'],
            'qr-odp' => ['foto' => 'Label QR ODP-KTM-021'],
            'rumah-pelanggan' => ['foto' => 'Rumah pelanggan SUMARNO'],
            's-clamp' => ['foto' => 'S-clamp terpasang di tiang'],
            'otp' => ['foto' => 'Kode OTP diterima pelanggan'],
            'valins' => ['foto' => 'Hasil valins -19.2 dBm'],
            'ukur-jaringan' => ['foto' => 'Speedtest 30 Mbps'],
            'lokasi-ont' => ['lat' => -7.6708, 'lng' => 109.6648, 'sumber' => 'device'],
        ]);

        $logic = HdTicket::updateOrCreate(
            ['nomor' => 'TKT-LOGIC-DEMO-012'],
            [
                'hd' => 'LOGIC',
                'sc_order' => 'SC-DEMO-2201',
                'order_id' => $order('WO-DEMO-022')->id,
                'technician_id' => $bayu->id,
                'status' => 'diproses',
                'data' => [
                    'scOrder' => 'SC-DEMO-2201',
                    'action' => 'REVOKE',
                    'scLama' => 'SC-DEMO-2290',
                    'scBaru' => 'SC-DEMO-2201',
                    'sto' => 'KTM',
                    'an' => 'SITI AMINAH',
                    'noInet' => '1212002201',
                    'odpLama' => 'ODP-KTM-009',
                    'odpBaru' => 'ODP-KTM-022',
                    'port' => '5/8',
                    'snLama' => 'ZTEG-DEMO-0032',
                    'snBaru' => 'ZTEG-DEMO-0114',
                    'trouble' => 'Pelanggan pindah alamat, revoke dari ODP lama ke ODP-KTM-022.',
                ],
                'dikirim_at' => now()->subDay()->setTime(9, 5),
                'diambil_at' => now()->subDay()->setTime(9, 42),
                'diambil_oleh_user_id' => $operator->id,
            ],
        );

        $this->bukti($logic, $bayu, [
            'odp-terbuka' => ['foto' => 'ODP tujuan dibuka sebelum revoke', 'lat' => -7.6742, 'lng' => 109.6691, 'sumber' => 'exif'],
            'odp-tertutup' => ['foto' => 'ODP tujuan setelah revoke'],
            'lokasi-odp' => ['lat' => -7.6742, 'lng' => 109.6691, 'sumber' => 'device'],
            'hasil-valins' => ['foto' => 'Valins akhir -18.8 dBm'],
        ]);

        $damanSelesai = now()->subDays(3)->setTime(10, 12);

        $daman = HdTicket::updateOrCreate(
            ['nomor' => 'TKT-DAMAN-DEMO-013'],
            [
                'hd' => 'DAMAN',
                'sc_order' => 'SC-DEMO-1901',
                'order_id' => $order('WO-DEMO-019')->id,
                'technician_id' => $bayu->id,
                'status' => 'selesai',
                'data' => [
                    'scOrder' => 'SC-DEMO-1901',
                    'odpLama' => 'ODP-KTM-004',
                    'crew' => 'CREW-01',
                    'odpBaru' => 'ODP-KTM-019',
                    'portBaru' => '2/8',
                    'alasanRevoke' => 'ODP lama penuh dan redaman tinggi; pelanggan dipindah ke ODP-KTM-019.',
                ],
                'dikirim_at' => now()->subDays(4)->setTime(7, 55),
                'diambil_at' => now()->subDays(4)->setTime(8, 30),
                'diambil_oleh_user_id' => $timDaman->id,
                'selesai_at' => $damanSelesai,
                'selesai_oleh_user_id' => $timDaman->id,
                'catatan_hd' => 'ODP diluruskan ke port 2/8. Redaman -18.6 dBm, pelanggan sudah normal dan sudah konfirmasi lewat telepon.',
            ],
        );

        $this->bukti($daman, $bayu, [
            'odp-terbuka' => ['foto' => 'ODP lama sebelum revoke'],
            'odp-tertutup' => ['foto' => 'ODP baru setelah revoke'],
            'lokasi-odp' => ['lat' => -7.6641, 'lng' => 109.6602, 'sumber' => 'device'],
            'hasil-valins' => ['foto' => 'Valins akhir -18.6 dBm'],
        ]);

        $dibatalkan = HdTicket::updateOrCreate(
            ['nomor' => 'TKT-LOGIC-DEMO-014'],
            [
                'hd' => 'LOGIC',
                'sc_order' => 'SC-DEMO-2301',
                'order_id' => $order('WO-DEMO-023')->id,
                'technician_id' => $bayu->id,
                'status' => 'dibatalkan',
                'data' => [
                    'scOrder' => 'SC-DEMO-2301',
                    'action' => 'REVOKE',
                    'sto' => 'KTM',
                    'an' => 'JUMADI',
                    'noInet' => '1212002301',
                    'odpLama' => 'ODP-KTM-007',
                    'odpBaru' => 'ODP-KTM-023',
                    'trouble' => 'Permintaan revoke awal sebelum ODP baru dicek kapasitasnya.',
                ],
                'dikirim_at' => now()->subHours(6),
                'batal_at' => now()->subHours(5),
                'batal_alasan' => 'ODP-KTM-023 port penuh; dibatalkan agar pelanggan tidak menunggu. Ajukan ulang setelah port ditambah.',
            ],
        );

        $dibatalkan->evidences()->delete();

        $damanAktif = HdTicket::updateOrCreate(
            ['nomor' => 'TKT-DAMAN-DEMO-015'],
            [
                'hd' => 'DAMAN',
                'sc_order' => 'SC-DEMO-2401',
                'order_id' => $order('WO-DEMO-024')->id,
                'technician_id' => $bayu->id,
                'status' => 'terkirim',
                'data' => [
                    'scOrder' => 'SC-DEMO-2401',
                    'odpLama' => 'ODP-KTM-006',
                    'crew' => 'CREW-01',
                    'odpBaru' => 'ODP-KTM-024',
                    'portBaru' => '3/8',
                    'alasanRevoke' => 'ODP lama penuh; minta pelurusan dan pengosongan port untuk pelanggan baru.',
                ],
                'dikirim_at' => now()->subHours(2),
            ],
        );

        $this->bukti($damanAktif, $bayu, [
            'odp-terbuka' => ['foto' => 'ODP lama dibuka sebelum revoke', 'lat' => -7.6761, 'lng' => 109.6712, 'sumber' => 'exif'],
            'odp-tertutup' => ['foto' => 'ODP baru setelah revoke'],
            'lokasi-odp' => ['lat' => -7.6761, 'lng' => 109.6712, 'sumber' => 'device'],
            'hasil-valins' => ['foto' => 'Valins awal -20.4 dBm'],
        ]);

        $dataPsbAlih = fn (string $sc, string $odp, string $idValins, string $sn) => [
            'scOrder' => $sc,
            'idValins' => $idValins,
            'order' => 'PSB',
            'odp' => $odp,
            'port' => '4/8',
            'sisa' => '4',
            'snOntBaru' => $sn,
            'stbId' => 'STB-DEMO-4502',
            'mitra' => 'PT Demo Net',
            'teknisi' => 'Bayu Setiawan',
            'crew' => 'CREW-01',
            'bc' => '10',
            'sclam' => '18',
            'breket' => '4',
            'otp' => '450218',
            'precon' => 'PRC-9021',
            'prekso' => 'OK',
            't7' => 'OK',
            'assTiang' => 'AMAN',
        ];

        $psbMenungguDaman = HdTicket::updateOrCreate(
            ['nomor' => 'TKT-PSB-DEMO-016'],
            [
                'hd' => 'PSB',
                'sc_order' => 'SC-DEMO-2501',
                'order_id' => $order('WO-DEMO-025')->id,
                'technician_id' => $bayu->id,
                'status' => 'menunggu_daman',
                'data' => $dataPsbAlih('SC-DEMO-2501', 'ODP-KTM-025', 'VLN-DEMO-7716', 'ZTEG-DEMO-0096'),
                'dikirim_at' => now()->subDay()->setTime(10, 5),
                'diambil_at' => now()->subDay()->setTime(10, 30),
                'diambil_oleh_user_id' => $operator->id,
                'catatan_psb' => 'Minta pelurusan lensa dan kosongkan ODP pelanggan sebelum VALINS akhir.',
                'dialihkan_daman_at' => now()->subHours(5),
            ],
        );

        $this->bukti($psbMenungguDaman, $bayu, [
            'odp-terbuka' => ['foto' => 'ODP terbuka di depan rumah SAPARI', 'lat' => -7.6691, 'lng' => 109.6653, 'sumber' => 'exif'],
            'odp-tertutup' => ['foto' => 'ODP kembali tertutup rapat'],
            'qr-odp' => ['foto' => 'Label QR ODP-KTM-025'],
            'rumah-pelanggan' => ['foto' => 'Rumah pelanggan SAPARI'],
            's-clamp' => ['foto' => 'S-clamp terpasang di tiang'],
            'otp' => ['foto' => 'Kode OTP diterima pelanggan'],
            'valins' => ['foto' => 'Hasil valins awal -21.0 dBm'],
            'ukur-jaringan' => ['foto' => 'Speedtest 30 Mbps'],
            'lokasi-ont' => ['lat' => -7.6689, 'lng' => 109.6658, 'sumber' => 'device'],
            'sn-ont' => ['foto' => 'SN ONT ZTEG-DEMO-0096'],
        ]);

        $psbDikerjakanDaman = HdTicket::updateOrCreate(
            ['nomor' => 'TKT-PSB-DEMO-017'],
            [
                'hd' => 'PSB',
                'sc_order' => 'SC-DEMO-2601',
                'order_id' => $order('WO-DEMO-026')->id,
                'technician_id' => $bayu->id,
                'status' => 'diproses_daman',
                'data' => $dataPsbAlih('SC-DEMO-2601', 'ODP-KTM-026', 'VLN-DEMO-7717', 'ZTEG-DEMO-0097'),
                'dikirim_at' => now()->subDay()->setTime(13, 10),
                'diambil_at' => now()->subDay()->setTime(13, 25),
                'diambil_oleh_user_id' => $operator->id,
                'catatan_psb' => 'ODP penuh, minta pelurusan dan pengosongan port untuk pelanggan.',
                'dialihkan_daman_at' => now()->subHours(7),
                'daman_diambil_at' => now()->subHours(4),
                'daman_oleh_user_id' => $timDaman->id,
            ],
        );

        $this->bukti($psbDikerjakanDaman, $bayu, [
            'odp-terbuka' => ['foto' => 'ODP terbuka di depan rumah SRI HARTATI', 'lat' => -7.6722, 'lng' => 109.6674, 'sumber' => 'exif'],
            'odp-tertutup' => ['foto' => 'ODP kembali tertutup rapat'],
            'qr-odp' => ['foto' => 'Label QR ODP-KTM-026'],
            'rumah-pelanggan' => ['foto' => 'Rumah pelanggan SRI HARTATI'],
            's-clamp' => ['foto' => 'S-clamp terpasang di tiang'],
            'otp' => ['foto' => 'Kode OTP diterima pelanggan'],
            'valins' => ['foto' => 'Hasil valins awal -20.8 dBm'],
            'ukur-jaringan' => ['foto' => 'Speedtest 30 Mbps'],
            'lokasi-ont' => ['lat' => -7.6720, 'lng' => 109.6679, 'sumber' => 'device'],
            'sn-ont' => ['foto' => 'SN ONT ZTEG-DEMO-0097'],
        ]);

        // Salinan jenis HD terakhir pada order, dipakai tabel monitoring.
        $order('WO-DEMO-021')->update(['hd' => 'PSB']);
        $order('WO-DEMO-022')->update(['hd' => 'LOGIC']);
        $order('WO-DEMO-024')->update(['hd' => 'DAMAN']);
        $order('WO-DEMO-025')->update(['hd' => 'PSB']);
        $order('WO-DEMO-026')->update(['hd' => 'PSB']);
    }

    /**
     * Buat/segarkan baris bukti tiket. Bukti foto memakai berkas contoh yang
     * memang dibuat di disk privat, jadi tombol lihat foto tidak menuju 404.
     *
     * @param  array<string, array{foto?: string, lat?: float, lng?: float, sumber?: string}>  $daftar
     */
    private function bukti(HdTicket $tiket, Technician $teknisi, array $daftar): void
    {
        foreach ($daftar as $jenis => $isi) {
            $foto = isset($isi['foto']) ? $this->fotoContoh($tiket, $jenis, $isi['foto']) : null;

            HdTicketEvidence::updateOrCreate(
                ['hd_ticket_id' => $tiket->id, 'jenis' => $jenis],
                [
                    'foto_path' => $foto['path'] ?? null,
                    'nama_file' => $foto['nama'] ?? null,
                    'mime' => $foto ? 'image/jpeg' : null,
                    'ukuran' => $foto['ukuran'] ?? null,
                    'lat' => $isi['lat'] ?? null,
                    'lng' => $isi['lng'] ?? null,
                    'akurasi' => isset($isi['lat']) ? 8.4 : null,
                    'sumber_gps' => $isi['sumber'] ?? null,
                    'diambil_at' => $tiket->dikirim_at ?? now(),
                    'oleh_user_id' => $teknisi->user_id,
                ],
            );
        }
    }

    /**
     * Foto contoh berlabel: bidang gelap, pita merah, dan keterangan langkah.
     * Ditulis ke disk privat yang sama dengan unggahan asli.
     *
     * @return array{path: string, nama: string, ukuran: int}
     */
    private function fotoContoh(HdTicket $tiket, string $jenis, string $keterangan): array
    {
        // Kanvas sengaja kecil: gambar tampil sebagai thumbnail selebar ±160px,
        // jadi teks harus dibuat relatif besar agar tetap terbaca.
        $lebar = 480;
        $tinggi = 360;
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imageantialias($gambar, true);

        for ($y = 0; $y < $tinggi; $y++) {
            $t = $y / $tinggi;
            $warna = imagecolorallocate(
                $gambar,
                (int) (22 + 20 * $t),
                (int) (30 + 24 * $t),
                (int) (44 + 32 * $t),
            );
            imageline($gambar, 0, $y, $lebar, $y, $warna);
        }

        // Bayangan lembut agar bidang tidak terlihat rata.
        $bayang = imagecolorallocatealpha($gambar, 120, 150, 190, 108);
        imagefilledellipse($gambar, 400, 60, 260, 260, $bayang);
        imagefilledellipse($gambar, 60, 320, 220, 220, $bayang);

        $putih = imagecolorallocate($gambar, 255, 255, 255);
        $redup = imagecolorallocate($gambar, 168, 182, 202);

        // Pita merah di kaki foto, seperti cap waktu kamera lapangan.
        imagefilledrectangle($gambar, 0, $tinggi - 46, $lebar, $tinggi, imagecolorallocate($gambar, 226, 35, 26));

        $judul = strtoupper(str_replace('-', ' ', $jenis));
        $font = $this->fontTebal();

        if ($font) {
            // Nama bukti bisa panjang; kecilkan huruf sampai muat di lebar foto.
            $ukuran = 40;
            while ($ukuran > 18) {
                $kotak = imagettfbbox($ukuran, 0, $font, $judul);
                if (($kotak[2] - $kotak[0]) <= $lebar - 56) {
                    break;
                }
                $ukuran -= 2;
            }

            imagettftext($gambar, $ukuran, 0, 28, 200, $putih, $font, $judul);
            imagettftext($gambar, 15, 0, 28, 240, $redup, $font, $keterangan);
            imagettftext($gambar, 13, 0, 28, $tinggi - 17, $putih, $font, $tiket->nomor.' - contoh bukti');
        } else {
            imagestring($gambar, 5, 24, 180, $judul, $putih);
            imagestring($gambar, 3, 24, 210, $keterangan, $redup);
            imagestring($gambar, 3, 24, $tinggi - 26, $tiket->nomor.' - contoh', $putih);
        }

        ob_start();
        imagejpeg($gambar, null, 82);
        $isi = (string) ob_get_clean();
        imagedestroy($gambar);

        $nama = $jenis.'.jpg';
        $path = "bukti/{$tiket->id}/{$nama}";
        Storage::disk('local')->put($path, $isi);

        return ['path' => $path, 'nama' => $nama, 'ukuran' => strlen($isi)];
    }

    /** Font tebal bila tersedia di mesin ini; tanpa font, teks memakai font bawaan GD. */
    private function fontTebal(): ?string
    {
        $kandidat = [
            'C:/Windows/Fonts/arialbd.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
        ];

        foreach ($kandidat as $berkas) {
            if (is_readable($berkas)) {
                return $berkas;
            }
        }

        return null;
    }
}
