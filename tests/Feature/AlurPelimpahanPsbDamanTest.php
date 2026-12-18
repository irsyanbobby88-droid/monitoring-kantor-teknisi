<?php

namespace Tests\Feature;

use App\Models\HdTicket;
use App\Models\Order;
use App\Models\Sto;
use App\Models\Technician;
use App\Models\User;
use App\Notifications\TiketHdDiperbarui;
use App\Support\HdSkema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Alur penuh permintaan PSB dari teknisi sampai order tuntas:
 * teknisi ajukan PSB → HD PSB ambil & minta pelurusan → HD DAMAN terima,
 * kerjakan, selesai & kembalikan → HD PSB konfirmasi + VALINS akhir & tutup
 * → teknisi menutup order.
 */
class AlurPelimpahanPsbDamanTest extends TestCase
{
    use RefreshDatabase;

    private User $teknisiUser;

    private Technician $teknisi;

    private Sto $sto;

    private User $hdPsb;

    private User $hdDaman;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->withoutVite();

        $this->sto = Sto::create(['kode' => 'KTM', 'nama' => 'Kebumen']);

        $this->teknisiUser = User::create([
            'name' => 'Bayu Setiawan',
            'email' => 'bayu@uji.test',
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
        $this->teknisi->stos()->attach($this->sto->id, ['utama' => true]);

        $this->hdPsb = User::create([
            'name' => 'Tim HD PSB',
            'email' => 'psb@uji.test',
            'peran' => 'hd_psb',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        $this->hdDaman = User::create([
            'name' => 'Tim HD DAMAN',
            'email' => 'daman@uji.test',
            'peran' => 'hd_daman',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);
    }

    private function order(): Order
    {
        return Order::create([
            'wonum' => 'WO-UJI-1',
            'sto_id' => $this->sto->id,
            'technician_id' => $this->teknisi->id,
            'customer_name' => 'Pelanggan Uji',
            'sc_order' => 'SC-UJI-1',
            'odp' => 'ODP-KTM/001',
            'tahap' => 'terkirim',
        ]);
    }

    /** Unggah sepuluh langkah bukti PSB berurutan sebagai teknisi pemilik. */
    private function lengkapiBuktiPsb(HdTicket $tiket): void
    {
        foreach (HdSkema::bukti('PSB') as $item) {
            $payload = ['jenis' => $item['id']];

            if ($item['jenis'] === 'foto') {
                $payload['foto'] = UploadedFile::fake()->image($item['id'].'.jpg');
            } else {
                $payload += ['lat' => -7.68, 'lng' => 109.5, 'sumber_gps' => 'device'];
            }

            $this->actingAs($this->teknisiUser, 'teknisi')
                ->post(route('lapangan.hd.bukti', $tiket), $payload)
                ->assertSessionHasNoErrors();
        }
    }

    public function test_alur_pelimpahan_psb_ke_daman_lalu_kembali_untuk_valins_akhir(): void
    {
        $order = $this->order();

        // Teknisi memulai pengerjaan order.
        foreach (['diterima', 'berangkat', 'pengerjaan'] as $step) {
            $this->actingAs($this->teknisiUser, 'teknisi')
                ->post(route('lapangan.order.tahap', $order), ['step' => $step])
                ->assertSessionHasNoErrors();
        }
        $this->assertSame('pengerjaan', $order->fresh()->tahap);

        // Teknisi mengajukan permintaan HD PSB.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.hd', $order), [
                'hd' => 'PSB',
                'data' => [
                    'scOrder' => 'SC-UJI-1',
                    'odp' => 'ODP-KTM/001',
                    'port' => '2/8',
                ],
            ])
            ->assertSessionHasNoErrors();

        $tiket = HdTicket::firstOrFail();
        $this->assertSame('draft', $tiket->status);
        $this->assertSame('PSB', $tiket->hd);
        $this->assertSame('SC-UJI-1', $tiket->sc_order);

        // Bukti belum lengkap → tiket belum boleh dikirim.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.kirim', $tiket))
            ->assertSessionHasErrors('bukti');

        $this->lengkapiBuktiPsb($tiket);
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.kirim', $tiket))
            ->assertSessionHasNoErrors();

        $tiket->refresh();
        $this->assertSame('terkirim', $tiket->status);
        $this->assertNotNull($tiket->dikirim_at);

        // Tiket baru tampil di antrean HD PSB, belum di HD DAMAN.
        $this->actingAs($this->hdPsb, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Hd/Index')
                ->where('tim', 'psb')
                ->has('tickets', 1)
                ->where('tickets.0.nomor', $tiket->nomor)
                ->where('tickets.0.status', 'terkirim')
            );
        $this->actingAs($this->hdDaman, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(fn (Assert $page) => $page->has('tickets', 0));

        // Order belum boleh ditutup selama tiket dipegang HD.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.tahap', $order), ['step' => 'selesai'])
            ->assertSessionHasErrors('step');

        // HD PSB mengambil tiket; teknisi menerima kabar pengambilan.
        $this->actingAs($this->hdPsb, 'kantor')
            ->post(route('hd.status', $tiket), ['aksi' => 'ambil'])
            ->assertSessionHasNoErrors();

        $tiket->refresh();
        $this->assertSame('diproses', $tiket->status);
        $this->assertSame($this->hdPsb->id, $tiket->diambil_oleh_user_id);
        $this->assertNotNull($tiket->diambil_at);
        $this->assertSame(1, $this->teknisiUser->notifications()->where('type', TiketHdDiperbarui::class)->count());

        // Permintaan pelurusan wajib membawa keterangan.
        $this->actingAs($this->hdPsb, 'kantor')
            ->post(route('hd.status', $tiket), ['aksi' => 'minta_daman'])
            ->assertSessionHasErrors('catatan');

        // HD DAMAN tidak boleh mengambil alih sebelum tiket dialihkan PSB.
        $this->actingAs($this->hdDaman, 'kantor')
            ->post(route('hd.status', $tiket), ['aksi' => 'ambil_daman'])
            ->assertSessionHasErrors('aksi');

        $this->actingAs($this->hdPsb, 'kantor')
            ->post(route('hd.status', $tiket), [
                'aksi' => 'minta_daman',
                'catatan' => 'Minta pelurusan lensa dan kosongkan ODP pelanggan.',
            ])
            ->assertSessionHasNoErrors();

        $tiket->refresh();
        $this->assertSame('menunggu_daman', $tiket->status);
        $this->assertSame('Minta pelurusan lensa dan kosongkan ODP pelanggan.', $tiket->catatan_psb);
        $this->assertNotNull($tiket->dialihkan_daman_at);

        // Serah terima internal tidak mengabari teknisi; tiket pindah antrean.
        $this->assertSame(1, $this->teknisiUser->notifications()->where('type', TiketHdDiperbarui::class)->count());

        $this->actingAs($this->hdPsb, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(fn (Assert $page) => $page->has('tickets', 0));

        $this->actingAs($this->hdDaman, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('tim', 'daman')
                ->has('tickets', 1)
                ->where('tickets.0.nomor', $tiket->nomor)
                ->where('tickets.0.status', 'menunggu_daman')
                ->where('tickets.0.catatan_psb', 'Minta pelurusan lensa dan kosongkan ODP pelanggan.')
            );

        // Lintas tim tetap ditolak di server.
        $this->actingAs($this->hdPsb, 'kantor')
            ->post(route('hd.status', $tiket), [
                'aksi' => 'selesai_daman',
                'catatan' => 'Coba selesaikan dari sisi PSB.',
            ])
            ->assertSessionHasErrors('aksi');
        $this->assertSame('menunggu_daman', $tiket->fresh()->status);

        // HD DAMAN menerima tiket dan mulai mengerjakan.
        $this->actingAs($this->hdDaman, 'kantor')
            ->post(route('hd.status', $tiket), ['aksi' => 'ambil_daman'])
            ->assertSessionHasNoErrors();

        $tiket->refresh();
        $this->assertSame('diproses_daman', $tiket->status);
        $this->assertSame($this->hdDaman->id, $tiket->daman_oleh_user_id);
        $this->assertNotNull($tiket->daman_diambil_at);

        // Selama dikerjakan DAMAN, tiket tidak terlihat di antrean aktif PSB
        // dan order tetap tidak boleh ditutup.
        $this->actingAs($this->hdPsb, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(fn (Assert $page) => $page->has('tickets', 0));

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.tahap', $order), ['step' => 'selesai'])
            ->assertSessionHasErrors('step');

        // Penyelesaian DAMAN wajib membawa keterangan hasil pengerjaan.
        $this->actingAs($this->hdDaman, 'kantor')
            ->post(route('hd.status', $tiket), ['aksi' => 'selesai_daman'])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($this->hdDaman, 'kantor')
            ->post(route('hd.status', $tiket), [
                'aksi' => 'selesai_daman',
                'catatan' => 'ODP diluruskan dan port dikosongkan, redaman -18.7 dBm.',
            ])
            ->assertSessionHasNoErrors();

        $tiket->refresh();
        $this->assertSame('kembali_psb', $tiket->status);
        $this->assertSame('ODP diluruskan dan port dikosongkan, redaman -18.7 dBm.', $tiket->catatan_daman);
        $this->assertNotNull($tiket->daman_selesai_at);

        // Tiket kembali ke antrean HD PSB, tidak lagi di antrean aktif DAMAN.
        $this->actingAs($this->hdDaman, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(fn (Assert $page) => $page->has('tickets', 0));

        $this->actingAs($this->hdPsb, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('tim', 'psb')
                ->has('tickets', 1)
                ->where('tickets.0.nomor', $tiket->nomor)
                ->where('tickets.0.status', 'kembali_psb')
                ->where('tickets.0.catatan_psb', 'Minta pelurusan lensa dan kosongkan ODP pelanggan.')
                ->where('tickets.0.catatan_daman', 'ODP diluruskan dan port dikosongkan, redaman -18.7 dBm.')
            );

        $this->actingAs($this->hdPsb, 'kantor')
            ->get(route('hd.index', ['status' => 'kembali_psb']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('tickets', 1)
                ->where('tickets.0.status', 'kembali_psb')
            );

        // Teknisi melihat tiket kembali ke PSB beserta keterangan DAMAN,
        // tetapi order tetap belum boleh ditutup sebelum PSB mengonfirmasi.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.order'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Order')
                ->where('orders.0.tiket.status', 'kembali_psb')
                ->where('orders.0.tiket.catatan_psb', 'Minta pelurusan lensa dan kosongkan ODP pelanggan.')
                ->where('orders.0.tiket.catatan_daman', 'ODP diluruskan dan port dikosongkan, redaman -18.7 dBm.')
            );

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.tahap', $order), ['step' => 'selesai'])
            ->assertSessionHasErrors('step');

        // DAMAN tidak boleh menutup tiket PSB walau sudah kembali ke PSB.
        $this->actingAs($this->hdDaman, 'kantor')
            ->post(route('hd.status', $tiket), [
                'aksi' => 'selesai',
                'catatan' => 'Coba tutup dari DAMAN.',
            ])
            ->assertSessionHasErrors('aksi');
        $this->assertSame('kembali_psb', $tiket->fresh()->status);

        // HD PSB mengonfirmasi ke teknisi dengan VALINS akhir lalu menutup tiket.
        $this->actingAs($this->hdPsb, 'kantor')
            ->post(route('hd.status', $tiket), [
                'aksi' => 'selesai',
                'catatan' => 'VALINS akhir -18.8 dBm, pelanggan sudah normal.',
            ])
            ->assertSessionHasNoErrors();

        $tiket->refresh();
        $this->assertSame('selesai', $tiket->status);
        $this->assertSame('VALINS akhir -18.8 dBm, pelanggan sudah normal.', $tiket->catatan_hd);
        $this->assertSame($this->hdPsb->id, $tiket->selesai_oleh_user_id);
        $this->assertNotNull($tiket->selesai_at);

        // Teknisi menerima kabar penutupan tiket beserta VALINS akhir.
        $kabar = $this->teknisiUser->notifications()
            ->where('type', TiketHdDiperbarui::class)
            ->get()
            ->first(fn ($n) => ($n->data['aksi'] ?? null) === 'selesai');
        $this->assertNotNull($kabar);
        $this->assertStringContainsString('VALINS akhir -18.8 dBm', $kabar->data['pesan']);

        // Antrean aktif kedua tim sudah bersih; tiket ada di filter selesai PSB.
        $this->actingAs($this->hdPsb, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(fn (Assert $page) => $page->has('tickets', 0));

        $this->actingAs($this->hdDaman, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(fn (Assert $page) => $page->has('tickets', 0));

        $this->actingAs($this->hdPsb, 'kantor')
            ->get(route('hd.index', ['status' => 'selesai']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('tickets', 1)
                ->where('tickets.0.status', 'selesai')
                ->where('tickets.0.catatan_hd', 'VALINS akhir -18.8 dBm, pelanggan sudah normal.')
            );

        // Teknisi melihat keterangan akhir dan bisa menutup order.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.order'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('orders.0.tiket.status', 'selesai')
                ->where('orders.0.tiket.catatan_hd', 'VALINS akhir -18.8 dBm, pelanggan sudah normal.')
                ->where('orders.0.tiket.catatan_daman', 'ODP diluruskan dan port dikosongkan, redaman -18.7 dBm.')
            );

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.tahap', $order), ['step' => 'selesai'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame('selesai', $order->tahap);
        $this->assertNotNull($order->selesai_at);
    }

    public function test_alur_hd_hanya_berjalan_di_aplikasi_utama_bukan_di_aplikasi_teknisi(): void
    {
        $order = $this->order();
        $tiket = HdTicket::create([
            'nomor' => 'TKT-PSB-20261215-201',
            'hd' => 'PSB',
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'terkirim',
            'data' => ['scOrder' => $order->sc_order],
        ]);

        // Teknisi tidak bisa membuka antrean HD atau memproses tiket dari sisi mana pun.
        // Karena portal terpisah, teknisi diarahkan ke login portal kantor.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('hd.index'))
            ->assertRedirect(route('login.kantor'));

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('hd.status', $tiket), ['aksi' => 'ambil'])
            ->assertRedirect(route('login.kantor'));
        $this->assertSame('terkirim', $tiket->fresh()->status);

        // Tanpa sesi teknisi aktif, peran HD tidak bisa membuka aplikasi teknisi.
        Auth::guard('teknisi')->logout();

        $this->actingAs($this->hdPsb, 'kantor')
            ->get(route('lapangan.order'))
            ->assertRedirect(route('login.teknisi'));

        $this->actingAs($this->hdDaman, 'kantor')
            ->get(route('lapangan.hd'))
            ->assertRedirect(route('login.teknisi'));
    }
}
