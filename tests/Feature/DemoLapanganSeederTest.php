<?php

namespace Tests\Feature;

use App\Models\HdTicket;
use App\Models\Order;
use App\Models\Technician;
use App\Models\User;
use Database\Seeders\DemoLapanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DemoLapanganSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Foto contoh tidak perlu benar-benar ditulis saat pengujian.
        Storage::fake('local');
    }

    public function test_seeder_aman_dijalankan_ulang(): void
    {
        $this->seed(DemoLapanganSeeder::class);
        $this->seed(DemoLapanganSeeder::class);

        $this->assertSame(1, Technician::where('kode', 'CREW-01')->count());
        $this->assertSame(1, Order::where('wonum', 'WO-DEMO-011')->count());
        $this->assertSame(1, HdTicket::where('nomor', 'TKT-PSB-DEMO-011')->count());
        $this->assertSame(4, User::whereIn('email', [
            'admin@kantor.test',
            'hd@kantor.test',
            'bayu@kantor.test',
            'nadia@kantor.test',
        ])->count());
    }

    public function test_tab_performance_terisi_target_dan_order_selesai(): void
    {
        $this->seed(DemoLapanganSeeder::class);

        $bayu = User::where('email', 'bayu@kantor.test')->firstOrFail();

        $this->actingAs($bayu, 'teknisi')
            ->get(route('lapangan.performance'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Performance')
                ->where('ringkasan.selesai', 10)
                ->where('ringkasan.target_wo', 12)
                ->where('ringkasan.capaian', 83)
                ->where('ringkasan.rata_tti', 40.7)
                ->where('ringkasan.target_tti', 45)
                ->has('terakhir', 5));
    }

    public function test_tab_hd_memuat_status_yang_beragam(): void
    {
        $this->seed(DemoLapanganSeeder::class);

        $bayu = User::where('email', 'bayu@kantor.test')->firstOrFail();

        $this->actingAs($bayu, 'teknisi')
            ->get(route('lapangan.hd'))
            ->assertInertia(function (Assert $page) {
                $status = collect($page->toArray()['props']['tiket'])->pluck('status');

                $this->assertContains('terkirim', $status);
                $this->assertContains('diproses', $status);
                $this->assertContains('selesai', $status);
                $this->assertContains('dibatalkan', $status);
            });
    }

    public function test_tab_hd_menampilkan_keterangan_dari_hd(): void
    {
        $this->seed(DemoLapanganSeeder::class);

        $tiket = HdTicket::where('nomor', 'TKT-DAMAN-DEMO-013')->firstOrFail();

        $this->assertSame('selesai', $tiket->status);
        $this->assertStringContainsString('Redaman -18.6 dBm', (string) $tiket->catatan_hd);
        $this->assertSame(4, $tiket->evidences()->count());
    }

    public function test_antrean_hd_daman_terisi_tiket_aktif_dan_alihan_psb(): void
    {
        $this->seed(DemoLapanganSeeder::class);

        $timDaman = User::where('email', 'hd.daman@kantor.test')->firstOrFail();
        $timPsb = User::where('email', 'hd@kantor.test')->firstOrFail();

        $this->actingAs($timDaman, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(function (Assert $page) {
                $tiket = collect($page->toArray()['props']['tickets']);

                $this->assertSame(
                    ['TKT-DAMAN-DEMO-015', 'TKT-PSB-DEMO-016', 'TKT-PSB-DEMO-017'],
                    $tiket->pluck('nomor')->sort()->values()->all(),
                );
                $this->assertSame('terkirim', $tiket->firstWhere('nomor', 'TKT-DAMAN-DEMO-015')['status']);
                $this->assertSame('menunggu_daman', $tiket->firstWhere('nomor', 'TKT-PSB-DEMO-016')['status']);
                $this->assertStringContainsString('pelurusan lensa', $tiket->firstWhere('nomor', 'TKT-PSB-DEMO-016')['catatan_psb']);
                $this->assertSame('diproses_daman', $tiket->firstWhere('nomor', 'TKT-PSB-DEMO-017')['status']);
            });

        // Tiket alihan PSB sedang dipegang DAMAN, jadi tidak tampil di antrean aktif PSB.
        $this->actingAs($timPsb, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(function (Assert $page) {
                $nomor = collect($page->toArray()['props']['tickets'])->pluck('nomor')->all();

                $this->assertNotContains('TKT-PSB-DEMO-016', $nomor);
                $this->assertNotContains('TKT-PSB-DEMO-017', $nomor);
                $this->assertNotContains('TKT-DAMAN-DEMO-015', $nomor);
            });
    }

    public function test_profil_teknisi_punya_lengkap_data_crew(): void
    {
        $this->seed(DemoLapanganSeeder::class);

        $bayu = User::where('email', 'bayu@kantor.test')->firstOrFail();

        $this->actingAs($bayu, 'teknisi')
            ->get(route('lapangan.profil'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Profil')
                ->where('teknisi.kode', 'CREW-01')
                ->where('teknisi.wilayah', 'Ketanggung Timur / Batang')
                ->where('teknisi.telepon', '+62 812-1100-2211')
                ->where('teknisi.status', 'bertugas')
                ->has('teknisi.sto', 2));
    }
}
