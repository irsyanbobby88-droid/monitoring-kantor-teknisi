<?php

namespace Tests\Feature;

use App\Models\HdTicket;
use App\Models\Order;
use App\Models\Sto;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Tab pelengkap aplikasi lapangan: Performance, HD, About, Profil. */
class LapanganHalamanTest extends TestCase
{
    use RefreshDatabase;

    private User $teknisiUser;

    private Technician $teknisi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $sto = Sto::create(['kode' => 'KTM', 'nama' => 'Kebumen']);

        $this->teknisiUser = User::create([
            'name' => 'Bayu Setiawan',
            'email' => 'bayu@halaman.test',
            'peran' => 'teknisi',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        $this->teknisi = Technician::create([
            'user_id' => $this->teknisiUser->id,
            'kode' => 'CREW-01',
            'nama' => 'Bayu Setiawan',
            'wilayah' => 'Bandung',
            'status' => 'bertugas',
        ]);
        $this->teknisi->stos()->attach($sto->id, ['utama' => true]);

        $order = Order::create([
            'wonum' => 'WO-HALAMAN-1',
            'sto_id' => $sto->id,
            'technician_id' => $this->teknisi->id,
            'customer_name' => 'Pelanggan Uji',
            'tahap' => 'selesai',
            'durasi_tti' => 120,
            'selesai_at' => now(),
        ]);

        HdTicket::create([
            'nomor' => 'TKT-LOGIC-20261211-900',
            'hd' => 'LOGIC',
            'sc_order' => 'SC-HALAMAN-1',
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'selesai',
            'data' => ['scOrder' => 'SC-HALAMAN-1'],
            'catatan_hd' => 'ODP diluruskan.',
        ]);
    }

    public function test_performance_meringkas_order_teknisi(): void
    {
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.performance'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Performance')
                ->where('ringkasan.total', 1)
                ->where('ringkasan.selesai', 1)
                ->where('ringkasan.rata_tti', 120)
                ->has('terakhir', 1)
                ->where('terakhir.0.wonum', 'WO-HALAMAN-1')
            );
    }

    public function test_hd_menampilkan_tiket_milik_teknisi(): void
    {
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.hd'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Hd')
                ->has('tiket', 1)
                ->where('tiket.0.nomor', 'TKT-LOGIC-20261211-900')
                ->where('tiket.0.catatan_hd', 'ODP diluruskan.')
            );
    }

    public function test_about_dan_profil_tampil_untuk_teknisi(): void
    {
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.about'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Lapangan/About'));

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.profil'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Profil')
                ->where('teknisi.kode', 'CREW-01')
                ->where('akun.email', 'bayu@halaman.test')
            );
    }

    public function test_peran_kantor_tidak_bisa_membuka_halaman_teknisi(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@halaman.test',
            'peran' => 'admin',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        foreach (['lapangan.performance', 'lapangan.hd', 'lapangan.about', 'lapangan.profil'] as $rute) {
            $this->actingAs($admin, 'kantor')
                ->get(route($rute))
                ->assertRedirect(route('login.teknisi'));
        }
    }
}
