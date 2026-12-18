<?php

namespace Tests\Feature;

use App\Models\HdTicket;
use App\Models\Order;
use App\Models\Sto;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Notifikasi dalam aplikasi untuk teknisi: dibuat saat tim HD mengubah status
 * tiket, tampil di props Inertia, dan bisa ditandai terbaca hanya oleh pemilik.
 */
class NotifikasiHdTest extends TestCase
{
    use RefreshDatabase;

    private User $teknisiUser;

    private Technician $teknisi;

    private User $hdUser;

    private Sto $sto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->sto = Sto::create(['kode' => 'KTM', 'nama' => 'Kebumen']);

        $this->teknisiUser = User::create([
            'name' => 'Bayu Setiawan',
            'email' => 'bayu@notif.test',
            'peran' => 'teknisi',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        $this->teknisi = Technician::create([
            'user_id' => $this->teknisiUser->id,
            'kode' => 'CREW-01',
            'nama' => 'Bayu Setiawan',
            'status' => 'bertugas',
        ]);

        $this->hdUser = User::create([
            'name' => 'Tim HD',
            'email' => 'hd@notif.test',
            'peran' => 'operator',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);
    }

    private function tiket(string $status = 'terkirim', string $hd = 'LOGIC', string $nomor = 'TKT-LOGIC-20261211-001'): HdTicket
    {
        $order = Order::create([
            'wonum' => 'WO-NOTIF-'.substr(md5($nomor), 0, 6),
            'sto_id' => $this->sto->id,
            'technician_id' => $this->teknisi->id,
            'customer_name' => 'Pelanggan Uji',
            'sc_order' => 'SC-NOTIF-1',
            'odp' => 'ODP-KTM/001',
            'tahap' => 'pengerjaan',
        ]);

        return HdTicket::create([
            'nomor' => $nomor,
            'hd' => $hd,
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => $status,
            'data' => ['scOrder' => $order->sc_order],
        ]);
    }

    public function test_hd_mengambil_tiket_mengirim_kabar_ke_teknisi(): void
    {
        $tiket = $this->tiket();

        $this->actingAs($this->hdUser, 'kantor')
            ->post(route('hd.status', $tiket), ['aksi' => 'ambil'])
            ->assertSessionHasNoErrors();

        $notifikasi = $this->teknisiUser->notifications()->first();
        $this->assertNotNull($notifikasi);
        $this->assertSame('ambil', $notifikasi->data['aksi']);
        $this->assertSame($tiket->nomor, $notifikasi->data['nomor']);
        $this->assertStringContainsString('diambil', $notifikasi->data['judul']);

        // Tim HD tidak mengirimi dirinya sendiri notifikasi.
        $this->assertCount(0, $this->hdUser->notifications);
    }

    public function test_selesai_membawa_keterangan_dan_batal_membawa_alasan(): void
    {
        $selesai = $this->tiket('diproses', 'PSB', 'TKT-PSB-20261211-001');
        $this->actingAs($this->hdUser, 'kantor')
            ->post(route('hd.status', $selesai), [
                'aksi' => 'selesai',
                'catatan' => 'ONT terpasang dan internet normal.',
            ])
            ->assertSessionHasNoErrors();

        $batal = $this->tiket('terkirim', 'DAMAN', 'TKT-DAMAN-20261211-001');
        $this->actingAs($this->hdUser, 'kantor')
            ->post(route('hd.status', $batal), [
                'aksi' => 'batal',
                'catatan' => 'ODP tidak ditemukan di lapangan.',
            ])
            ->assertSessionHasNoErrors();

        $daftar = $this->teknisiUser->notifications()->latest('created_at')->get();
        $this->assertCount(2, $daftar);

        $alasan = $daftar->firstWhere('data.aksi', 'batal');
        $this->assertNotNull($alasan);
        $this->assertStringContainsString('ODP tidak ditemukan', $alasan->data['pesan']);
        $this->assertSame('DAMAN', $alasan->data['hd']);

        $keterangan = $daftar->firstWhere('data.aksi', 'selesai');
        $this->assertNotNull($keterangan);
        $this->assertStringContainsString('internet normal', $keterangan->data['pesan']);
    }

    public function test_teknisi_lain_tidak_menerima_kabar(): void
    {
        $lain = User::create([
            'name' => 'Nadia',
            'email' => 'nadia@notif.test',
            'peran' => 'teknisi',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);
        Technician::create([
            'user_id' => $lain->id,
            'kode' => 'CREW-02',
            'nama' => 'Nadia',
            'status' => 'bertugas',
        ]);

        $this->actingAs($this->hdUser, 'kantor')
            ->post(route('hd.status', $this->tiket()), ['aksi' => 'ambil'])
            ->assertSessionHasNoErrors();

        $this->assertCount(1, $this->teknisiUser->notifications);
        $this->assertCount(0, $lain->notifications);
    }

    public function test_panel_lapangan_menampilkan_notifikasi_dan_bisa_ditandai_terbaca(): void
    {
        $this->actingAs($this->hdUser, 'kantor')
            ->post(route('hd.status', $this->tiket()), ['aksi' => 'ambil'])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.order'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Order')
                ->where('notifikasi.baru', 1)
                ->has('notifikasi.daftar', 1)
                ->where('notifikasi.daftar.0.data.aksi', 'ambil')
                ->where('notifikasi.daftar.0.dibaca', false)
            );

        $notifikasi = $this->teknisiUser->notifications()->firstOrFail();

        $this->post(route('lapangan.notifikasi.baca', $notifikasi->id))->assertRedirect();
        $this->assertNotNull($notifikasi->fresh()->read_at);

        $this->post(route('lapangan.notifikasi.semua'))->assertRedirect();
        $this->assertSame(0, $this->teknisiUser->unreadNotifications()->count());
    }

    public function test_polling_lonceng_mengembalikan_kabar_tanpa_reload(): void
    {
        $this->actingAs($this->hdUser, 'kantor')
            ->post(route('hd.status', $this->tiket()), ['aksi' => 'ambil'])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->getJson(route('lapangan.notifikasi.daftar'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('baru', 1)
            ->assertJsonPath('daftar.0.data.aksi', 'ambil')
            ->assertJsonPath('daftar.0.dibaca', false);

        // Rute lapangan hanya untuk sesi teknisi; tanpa sesi itu permintaan ditolak.
        Auth::guard('teknisi')->logout();

        $this->actingAs($this->hdUser, 'kantor')
            ->getJson(route('lapangan.notifikasi.daftar'))
            ->assertUnauthorized();
    }

    public function test_notifikasi_orang_lain_tidak_bisa_ditandai(): void
    {
        $this->actingAs($this->hdUser, 'kantor')
            ->post(route('hd.status', $this->tiket()), ['aksi' => 'ambil'])
            ->assertSessionHasNoErrors();

        $notifikasi = $this->teknisiUser->notifications()->firstOrFail();

        $lain = User::create([
            'name' => 'Teknisi Lain',
            'email' => 'lain@notif.test',
            'peran' => 'teknisi',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);
        Technician::create([
            'user_id' => $lain->id,
            'kode' => 'CREW-03',
            'nama' => 'Teknisi Lain',
            'status' => 'bertugas',
        ]);

        $this->actingAs($lain, 'teknisi')
            ->post(route('lapangan.notifikasi.baca', $notifikasi->id))
            ->assertForbidden();

        $this->assertNull($notifikasi->fresh()->read_at);
    }
}
