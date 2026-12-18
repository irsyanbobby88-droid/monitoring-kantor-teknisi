<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PerformanceTarget;
use App\Models\Sto;
use App\Models\Technician;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardMasterTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function userPeran(string $peran, string $email): User
    {
        return User::create([
            'name' => 'Pengguna '.$peran,
            'email' => $email,
            'peran' => $peran,
            'aktif' => true,
            'password' => 'rahasia123',
        ]);
    }

    public function test_admin_melihat_fieldstats_dengan_data_db(): void
    {
        Carbon::setTestNow('2026-12-15 09:00:00');
        $admin = $this->userPeran('admin', 'admin@dash.test');

        $sto = Sto::create(['kode' => 'KTM', 'nama' => 'Kotamobagu']);
        $bayu = Technician::create([
            'kode' => 'CREW-01', 'nama' => 'Bayu Setiawan',
            'wilayah' => 'Bandung · Area 1', 'status' => 'bertugas',
        ]);
        $nadi = Technician::create([
            'kode' => 'CREW-02', 'nama' => 'Nadia Puspita',
            'wilayah' => 'Bandung · Area 2', 'status' => 'standby',
        ]);
        Technician::create([
            'kode' => 'CREW-03', 'nama' => 'Rizal Maulana',
            'wilayah' => 'Cimahi · Area 3', 'status' => 'offline',
        ]);

        $target = PerformanceTarget::create([
            'periode' => '2026-12',
            'target_wo' => 6,
            'target_tti_menit' => 180,
            'target_sla_persen' => 95,
            'target_tepat_waktu_persen' => 90,
        ]);

        // 2 WO selesai minggu ini (Sen 14 & Sel 15 Des 2026), 1 dalam proses, 1 menunggu.
        Order::create([
            'wonum' => 'WO-1', 'sto_id' => $sto->id, 'technician_id' => $bayu->id,
            'customer_name' => 'A', 'tahap' => 'selesai',
            'selesai_at' => '2026-12-14 10:00:00', 'durasi_tti' => 120,
            'tanggal' => '2026-12-14',
        ]);
        Order::create([
            'wonum' => 'WO-2', 'sto_id' => $sto->id, 'technician_id' => $bayu->id,
            'customer_name' => 'B', 'tahap' => 'selesai',
            'selesai_at' => '2026-12-15 08:00:00', 'durasi_tti' => 200,
            'tanggal' => '2026-12-15',
        ]);
        Order::create([
            'wonum' => 'WO-3', 'sto_id' => $sto->id, 'technician_id' => $nadi->id,
            'customer_name' => 'C', 'tahap' => 'pengerjaan', 'tanggal' => '2026-12-15',
        ]);
        Order::create([
            'wonum' => 'WO-4', 'sto_id' => $sto->id, 'technician_id' => $nadi->id,
            'customer_name' => 'D', 'tahap' => 'terkirim', 'tanggal' => '2026-12-15',
        ]);

        $target->snapshots()->create([
            'technician_id' => $bayu->id,
            'closed_wo' => 2, 'sla_persen' => 97, 'tepat_waktu_persen' => 92,
            'rata_tti_menit' => 114, 'skor' => 98,
        ]);

        $this->actingAs($admin, 'kantor')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('ringkasan.total', 3)
                ->where('ringkasan.today', 1)
                ->where('ringkasan.ordered', 1)
                ->where('ringkasan.idle', 2)
                ->where('ringkasan.openOrders', 2)
                ->where('ringkasan.areas', 3)
                ->where('aktivitas.weekly.target', 6)
                ->where('aktivitas.weekly.days.0.value', 1)
                ->where('aktivitas.weekly.days.1.value', 1)
                ->where('aktivitas.monthly.target', 42)
                ->where('metrik.0.value', 2)
                ->where('metrik.1.value', 97)
                ->where('metrik.2.value', 1.9)
                ->where('performa.rows.0.name', 'Bayu Setiawan')
                ->where('performa.rows.0.score', 98)
                ->where('performa.rows.0.grade', 'Sangat baik')
                ->where('performa.average', 98)
                ->where('kalender.activeDate', '2026-12-15')
            );
    }

    public function test_teknisi_dan_hd_tetap_dialihkan(): void
    {
        $teknisi = $this->userPeran('teknisi', 'tukang@dash.test');
        $psb = $this->userPeran('hd_psb', 'psb@dash.test');
        $daman = $this->userPeran('hd_daman', 'daman@dash.test');

        $this->actingAs($teknisi, 'kantor')->get(route('dashboard'))
            ->assertRedirect(route('lapangan.order'));
        $this->actingAs($psb, 'kantor')->get(route('dashboard'))
            ->assertRedirect(route('hd.jenis', 'psb'));
        $this->actingAs($daman, 'kantor')->get(route('dashboard'))
            ->assertRedirect(route('hd.jenis', 'daman'));
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        // Tamu area dashboard diarahkan ke portal kantor (bukan pemilih umum).
        $this->get(route('dashboard'))->assertRedirect(route('login.kantor'));
    }

    public function test_tanpa_target_dan_snapshot_halaman_tetap_muat(): void
    {
        Carbon::setTestNow('2026-12-15 09:00:00');
        $viewer = $this->userPeran('viewer', 'lihat@dash.test');

        $this->actingAs($viewer, 'kantor')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('targetOperasional', [])
                ->where('performa.rows', [])
            );
    }
}
