<?php

namespace Tests\Feature;

use App\Models\HdTicket;
use App\Models\Order;
use App\Models\Sto;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AlurOrderHdTest extends TestCase
{
    use RefreshDatabase;

    private User $teknisiUser;

    private Technician $teknisi;

    private Sto $sto;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        // Halaman Inertia memakai @vite di Blade; aset build tidak diperlukan
        // untuk menguji props, jadi direktif itu dilewati.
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
    }

    private function order(array $ubah = []): Order
    {
        return Order::create(array_merge([
            'wonum' => 'WO-UJI-1',
            'sto_id' => $this->sto->id,
            'technician_id' => $this->teknisi->id,
            'customer_name' => 'Pelanggan Uji',
            'sc_order' => 'SC-UJI-1',
            'odp' => 'ODP-KTM/001',
            'tahap' => 'terkirim',
        ], $ubah));
    }

    private function teknisiLain(): User
    {
        $user = User::create([
            'name' => 'Nadia',
            'email' => 'nadia@uji.test',
            'peran' => 'teknisi',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        Technician::create([
            'user_id' => $user->id,
            'kode' => 'CREW-02',
            'nama' => 'Nadia',
            'status' => 'bertugas',
        ]);

        return $user;
    }

    public function test_tahap_order_harus_berurutan(): void
    {
        $order = $this->order();

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.tahap', $order), ['step' => 'diterima'])
            ->assertRedirect();

        $this->assertSame('diterima', $order->fresh()->tahap);
        $this->assertDatabaseHas('order_steps', [
            'order_id' => $order->id,
            'step' => 'diterima',
            'oleh_user_id' => $this->teknisiUser->id,
        ]);

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.tahap', $order), ['step' => 'selesai'])
            ->assertSessionHasErrors('step');

        $this->assertSame('diterima', $order->fresh()->tahap);
    }

    public function test_order_teknisi_lain_tidak_bisa_diubah(): void
    {
        $order = $this->order();

        $this->actingAs($this->teknisiLain(), 'teknisi')
            ->post(route('lapangan.order.tahap', $order), ['step' => 'diterima'])
            ->assertForbidden();
    }

    public function test_hd_hanya_bisa_diajukan_di_tahap_pengerjaan(): void
    {
        $order = $this->order();

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.hd', $order), [
                'hd' => 'DAMAN',
                'data' => ['scOrder' => 'SC-UJI-1', 'odpBaru' => 'ODP-KTM/009', 'alasanRevoke' => 'Pelurusan'],
            ])
            ->assertSessionHasErrors('hd');

        $order->update(['tahap' => 'pengerjaan']);

        // Isian wajib DAMAN yang kosong tetap ditolak.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.hd', $order), [
                'hd' => 'DAMAN',
                'data' => ['scOrder' => 'SC-UJI-1', 'odpBaru' => ''],
            ])
            ->assertSessionHasErrors('data.odpBaru');
    }

    public function test_sc_order_hd_tampil_dan_terisi_otomatis_dari_detail_order(): void
    {
        $scOrderDetail = 'AOk4261130055717673af9';
        $order = $this->order([
            'tahap' => 'pengerjaan',
            'sc_order' => 'PXHRF5UGJIOAQ7ZMKKPS7FQ92-'.$scOrderDetail.'_1-IV8JC09_DELIVER',
        ]);

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.order'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Order')
                ->where('orders.0.sc_order_tampil', $scOrderDetail)
                ->where('skema.DAMAN.fields.0.key', 'scOrder')
                ->where('skema.DAMAN.fields.0.terkunci', true)
            );

        // SC ORDER tetap tampil, tetapi nilainya diambil dari detail order.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.hd', $order), [
                'hd' => 'DAMAN',
                'data' => ['odpBaru' => 'ODP-KTM/009', 'alasanRevoke' => 'Pelurusan'],
            ])
            ->assertSessionHasNoErrors();

        $tiket = HdTicket::firstOrFail();
        $this->assertSame($scOrderDetail, $tiket->sc_order);
        $this->assertSame($scOrderDetail, $tiket->data['scOrder']);
    }

    public function test_isian_data_draf_hd_bisa_diubah(): void
    {
        $order = $this->order([
            'tahap' => 'pengerjaan',
            'sc_order' => 'PXHRF5UGJIOAQ7ZMKKPS7FQ92-AOk4261130055717673af9_1-IV8JC09_DELIVER',
        ]);

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.hd', $order), [
                'hd' => 'DAMAN',
                'data' => ['odpBaru' => 'ODP-KTM/009', 'alasanRevoke' => 'Pelurusan'],
            ])
            ->assertSessionHasNoErrors();

        $tiket = HdTicket::firstOrFail();

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->patch(route('lapangan.hd.data', $tiket), [
                'data' => ['odpBaru' => 'ODP-KTM/010', 'alasanRevoke' => 'Salah ketik ODP'],
            ])
            ->assertSessionHasNoErrors();

        $tiket->refresh();
        $this->assertSame('ODP-KTM/010', $tiket->data['odpBaru']);
        $this->assertSame('Salah ketik ODP', $tiket->data['alasanRevoke']);
        // SC ORDER tetap dari detail order walau tidak ikut dikirim.
        $this->assertSame('AOk4261130055717673af9', $tiket->data['scOrder']);

        // Isian wajib yang dikosongkan tetap ditolak.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->patch(route('lapangan.hd.data', $tiket), [
                'data' => ['odpBaru' => '', 'alasanRevoke' => 'Pelurusan'],
            ])
            ->assertSessionHasErrors('data.odpBaru');

        // Teknisi lain tidak boleh mengubah draf milik orang lain.
        $this->actingAs($this->teknisiLain(), 'teknisi')
            ->patch(route('lapangan.hd.data', $tiket), [
                'data' => ['odpBaru' => 'ODP-KTM/011', 'alasanRevoke' => 'Pelurusan'],
            ])
            ->assertForbidden();
    }

    public function test_alur_lengkap_order_ke_hd_sampai_selesai(): void
    {
        $order = $this->order(['tahap' => 'pengerjaan']);

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.hd', $order), [
                'hd' => 'DAMAN',
                'data' => [
                    'scOrder' => 'SC-UJI-1',
                    'odpLama' => 'ODP-KTM/001',
                    'odpBaru' => 'ODP-KTM/009',
                    'alasanRevoke' => 'Pelurusan, ODP inputan penuh',
                ],
            ])
            ->assertSessionHasNoErrors();

        $tiket = HdTicket::firstOrFail();
        $this->assertSame('draft', $tiket->status);
        $this->assertSame($order->id, $tiket->order_id);
        $this->assertSame('SC-UJI-1', $tiket->sc_order);
        $this->assertMatchesRegularExpression('/^TKT-DAMAN-\d{8}-001$/', $tiket->nomor);

        // Kirim sebelum bukti lengkap harus ditolak.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.kirim', $tiket))
            ->assertSessionHasErrors('bukti');

        // Bukti berurutan: langkah kedua ditolak saat langkah pertama belum ada.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.bukti', $tiket), [
                'jenis' => 'odp-tertutup',
                'foto' => UploadedFile::fake()->image('tertutup.jpg'),
            ])
            ->assertSessionHasErrors('jenis');

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.bukti', $tiket), [
                'jenis' => 'odp-terbuka',
                'foto' => UploadedFile::fake()->image('terbuka.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.bukti', $tiket), [
                'jenis' => 'odp-tertutup',
                'foto' => UploadedFile::fake()->image('tertutup.jpg'),
            ])
            ->assertSessionHasNoErrors();

        // Bukti lokasi tanpa koordinat ditolak.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.bukti', $tiket), ['jenis' => 'lokasi-odp'])
            ->assertSessionHasErrors('lat');

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.bukti', $tiket), [
                'jenis' => 'lokasi-odp',
                'lat' => -6.9,
                'lng' => 109.6,
                'sumber_gps' => 'device',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.bukti', $tiket), [
                'jenis' => 'hasil-valins',
                'foto' => UploadedFile::fake()->image('valins.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.kirim', $tiket))
            ->assertSessionHasNoErrors();

        $this->assertSame('terkirim', $tiket->fresh()->status);
        $this->assertNotNull($tiket->fresh()->dikirim_at);

        // Order tidak boleh ditutup selama HD belum selesai.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.tahap', $order), ['step' => 'selesai'])
            ->assertSessionHasErrors('step');

        $hd = User::create([
            'name' => 'Tim HD',
            'email' => 'hd@uji.test',
            'peran' => 'operator',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        $this->actingAs($hd, 'kantor');
        $this->post(route('hd.status', $tiket), ['aksi' => 'ambil'])->assertSessionHasNoErrors();
        $this->assertSame('diproses', $tiket->fresh()->status);

        // Selesai tanpa keterangan ditolak.
        $this->post(route('hd.status', $tiket), ['aksi' => 'selesai'])->assertSessionHasErrors('catatan');

        $this->post(route('hd.status', $tiket), [
            'aksi' => 'selesai',
            'catatan' => 'ODP diluruskan ke port 3/8, redaman -19 dBm.',
        ])->assertSessionHasNoErrors();

        $tiket->refresh();
        $this->assertSame('selesai', $tiket->status);
        $this->assertSame('ODP diluruskan ke port 3/8, redaman -19 dBm.', $tiket->catatan_hd);

        // Halaman teknisi menampilkan status dan keterangan HD.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.order'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Order')
                ->where('orders.0.tiket.status', 'selesai')
                ->where('orders.0.tiket.catatan_hd', 'ODP diluruskan ke port 3/8, redaman -19 dBm.')
                ->where('orders.0.tiket.boleh_dikirim', true)
            );

        // Setelah HD selesai, teknisi bisa menutup order.
        $this->post(route('lapangan.order.tahap', $order), ['step' => 'selesai'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame('selesai', $order->tahap);
        $this->assertNotNull($order->selesai_at);
    }

    public function test_detail_order_memuat_data_tiket_alamat_dan_sc_order_ao(): void
    {
        $this->order([
            'wonum' => 'WO-DETAIL-1',
            'customer_name' => 'PT UJI',
            'sc_order' => 'FMC261104141127095004620-AOk4261104022618432f82c40_110480254-863281915~WSA',
            'odp' => 'ODP-KTM/009',
            'status_bima' => 'COMPWORK',
            'data_bima' => [
                'ADDRESS' => 'Jl. Merdeka No. 1, Pemalang',
                'ORDERIDTSEL' => 'AOk4261104022618432f82c40',
            ],
            'data_kpro' => [
                'TIKETID' => 'INF010297468|WFM|Kendala Pelanggan',
                'CUSTOMERADDRESS' => 'J*. M******* N*. 1, P*******',
            ],
        ]);

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.order'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Order')
                ->where('orders.0.tiket_order', 'INF010297468|WFM|Kendala Pelanggan')
                ->where('orders.0.alamat', 'Jl. Merdeka No. 1, Pemalang')
                ->where('orders.0.status_bima', 'COMPWORK')
                ->where('orders.0.sc_order_tampil', 'AOk4261104022618432f82c40')
                ->where('orders.0.sc_order', 'FMC261104141127095004620-AOk4261104022618432f82c40_110480254-863281915~WSA')
            );
    }

    public function test_draf_hd_menahan_order_dan_bisa_dihapus(): void
    {
        $order = $this->order(['tahap' => 'pengerjaan']);

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.hd', $order), [
                'hd' => 'LOGIC',
                'data' => ['scOrder' => 'SC-UJI-1', 'odpBaru' => 'ODP-KTM/010'],
            ])
            ->assertSessionHasNoErrors();

        $tiket = HdTicket::firstOrFail();

        // Jenis HD yang diajukan ikut tercatat ringkas di order.
        $this->assertSame('LOGIC', $order->fresh()->hd);

        // Draf belum dikirim, tetapi order tetap tidak boleh ditutup.
        $this->post(route('lapangan.order.tahap', $order), ['step' => 'selesai'])
            ->assertSessionHasErrors('step');

        $this->post(route('lapangan.hd.draf', $tiket))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('hd_tickets', ['id' => $tiket->id]);
        $this->assertNull($order->fresh()->hd, 'Penanda HD harus kosong setelah tiket terakhir dihapus.');

        $this->post(route('lapangan.order.tahap', $order), ['step' => 'selesai'])
            ->assertSessionHasNoErrors();
        $this->assertSame('selesai', $order->fresh()->tahap);
    }

    public function test_pembatalan_hd_wajib_alasan(): void
    {
        $order = $this->order(['tahap' => 'pengerjaan']);
        $tiket = HdTicket::create([
            'nomor' => 'TKT-DAMAN-20261211-001',
            'hd' => 'DAMAN',
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'terkirim',
            'data' => ['scOrder' => $order->sc_order, 'odpBaru' => 'ODP-KTM/010', 'alasanRevoke' => 'Pelurusan'],
        ]);

        $hd = User::create([
            'name' => 'Tim HD',
            'email' => 'hd2@uji.test',
            'peran' => 'operator',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        $this->actingAs($hd, 'kantor')
            ->post(route('hd.status', $tiket), ['aksi' => 'batal'])
            ->assertSessionHasErrors('catatan');

        $this->post(route('hd.status', $tiket), ['aksi' => 'batal', 'catatan' => 'ODP tidak ditemukan di lapangan'])
            ->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $tiket->fresh()->status);
        $this->assertSame('ODP tidak ditemukan di lapangan', $tiket->fresh()->batal_alasan);
    }

    public function test_filter_draf_antrean_hd_menampilkan_draf(): void
    {
        $order = $this->order(['tahap' => 'pengerjaan']);
        HdTicket::create([
            'nomor' => 'TKT-LOGIC-20261211-001',
            'hd' => 'LOGIC',
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'draft',
            'data' => ['scOrder' => $order->sc_order, 'odpBaru' => 'ODP-KTM/011'],
        ]);

        $hd = User::create([
            'name' => 'Tim HD',
            'email' => 'hd3@uji.test',
            'peran' => 'operator',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        $this->actingAs($hd, 'kantor')
            ->get(route('hd.index', ['status' => 'draf']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Hd/Index')
                ->has('tickets', 1)
                ->where('tickets.0.status', 'draft')
            );
    }

    public function test_tiket_psb_dialihkan_ke_daman_lalu_kembali_ke_psb_dan_ditutup(): void
    {
        $order = $this->order(['tahap' => 'pengerjaan']);
        $tiket = HdTicket::create([
            'nomor' => 'TKT-PSB-20261215-001',
            'hd' => 'PSB',
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'terkirim',
            'data' => ['scOrder' => $order->sc_order],
        ]);

        $hd = User::create([
            'name' => 'Tim HD',
            'email' => 'hd-psb@uji.test',
            'peran' => 'operator',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        $this->actingAs($hd, 'kantor');
        $this->post(route('hd.status', $tiket), ['aksi' => 'ambil'])->assertSessionHasNoErrors();
        $this->assertSame('diproses', $tiket->fresh()->status);

        // Permintaan pelurusan wajib membawa keterangan dari HD PSB.
        $this->post(route('hd.status', $tiket), ['aksi' => 'minta_daman'])->assertSessionHasErrors('catatan');
        $this->post(route('hd.status', $tiket), [
            'aksi' => 'minta_daman',
            'catatan' => 'Minta pelurusan lensa dan kosongkan ODP pelanggan.',
        ])->assertSessionHasNoErrors();

        $tiket->refresh();
        $this->assertSame('menunggu_daman', $tiket->status);
        $this->assertSame('Minta pelurusan lensa dan kosongkan ODP pelanggan.', $tiket->catatan_psb);
        $this->assertNotNull($tiket->dialihkan_daman_at);

        // Tiket langsung masuk antrean HD DAMAN.
        $this->get(route('hd.index', ['tim' => 'daman']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Hd/Index')
                ->where('tim', 'daman')
                ->has('tickets', 1)
                ->where('tickets.0.status', 'menunggu_daman')
                ->where('tickets.0.catatan_psb', 'Minta pelurusan lensa dan kosongkan ODP pelanggan.')
            );

        $this->post(route('hd.status', $tiket), ['aksi' => 'ambil_daman'])->assertSessionHasNoErrors();
        $this->assertSame('diproses_daman', $tiket->fresh()->status);
        $this->assertNotNull($tiket->fresh()->daman_diambil_at);

        // Hasil DAMAN wajib disertai keterangan.
        $this->post(route('hd.status', $tiket), ['aksi' => 'selesai_daman'])->assertSessionHasErrors('catatan');
        $this->post(route('hd.status', $tiket), [
            'aksi' => 'selesai_daman',
            'catatan' => 'ODP diluruskan dan port dikosongkan.',
        ])->assertSessionHasNoErrors();

        $tiket->refresh();
        $this->assertSame('kembali_psb', $tiket->status);
        $this->assertSame('ODP diluruskan dan port dikosongkan.', $tiket->catatan_daman);
        $this->assertNotNull($tiket->daman_selesai_at);

        // Teknisi melihat tiket kembali ke PSB beserta keterangan DAMAN.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.order'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Order')
                ->where('orders.0.tiket.status', 'kembali_psb')
                ->where('orders.0.tiket.catatan_daman', 'ODP diluruskan dan port dikosongkan.')
            );

        // PSB mengonfirmasi ke teknisi dengan VALINS akhir lalu menutup tiket.
        $this->actingAs($hd, 'kantor');
        $this->post(route('hd.status', $tiket), [
            'aksi' => 'selesai',
            'catatan' => 'VALINS akhir -18.8 dBm. Pelanggan sudah normal.',
        ])->assertSessionHasNoErrors();

        $tiket->refresh();
        $this->assertSame('selesai', $tiket->status);
        $this->assertSame('VALINS akhir -18.8 dBm. Pelanggan sudah normal.', $tiket->catatan_hd);
        $this->assertNotNull($tiket->selesai_at);

        // Setelah konfirmasi PSB, teknisi bisa menutup order.
        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.order.tahap', $order), ['step' => 'selesai'])
            ->assertSessionHasNoErrors();
        $this->assertSame('selesai', $order->fresh()->tahap);
    }

    public function test_hanya_tiket_psb_diproses_yang_bisa_dialihkan_ke_daman(): void
    {
        $order = $this->order(['tahap' => 'pengerjaan']);
        $tiket = HdTicket::create([
            'nomor' => 'TKT-LOGIC-20261215-001',
            'hd' => 'LOGIC',
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'diproses',
            'data' => ['scOrder' => $order->sc_order],
        ]);

        $hd = User::create([
            'name' => 'Tim HD',
            'email' => 'hd-logic@uji.test',
            'peran' => 'operator',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        $this->actingAs($hd, 'kantor')
            ->post(route('hd.status', $tiket), [
                'aksi' => 'minta_daman',
                'catatan' => 'Coba alihkan tiket logic.',
            ])
            ->assertSessionHasErrors('aksi');

        $this->assertSame('diproses', $tiket->fresh()->status);
    }

    /** JPEG kecil berisi blok GPS EXIF, dibuat tanpa pustaka tambahan. */
    private function jpegDenganGps(): string
    {
        $gambar = imagecreatetruecolor(12, 12);
        ob_start();
        imagejpeg($gambar, null, 60);
        $jpeg = ob_get_clean();

        $tiff = "II*\x00".pack('V', 8)
            .pack('v', 1).pack('vvVV', 0x8825, 4, 1, 26).pack('V', 0);

        $dataMulai = 26 + 54;
        $tiff .= pack('v', 4)
            .pack('vvV', 1, 2, 2)."S\x00\x00\x00"
            .pack('vvVV', 2, 5, 3, $dataMulai)
            .pack('vvV', 3, 2, 2)."E\x00\x00\x00"
            .pack('vvVV', 4, 5, 3, $dataMulai + 24)
            .pack('V', 0)
            .pack('VV', 6, 1).pack('VV', 54, 1).pack('VV', 0, 1)
            .pack('VV', 109, 1).pack('VV', 36, 1).pack('VV', 0, 1);

        $payload = "Exif\x00\x00".$tiff;
        $app1 = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;

        return substr($jpeg, 0, 2).$app1.substr($jpeg, 2);
    }

    public function test_foto_unggahan_membawa_gps_dari_exif(): void
    {
        $order = $this->order(['tahap' => 'pengerjaan']);
        $tiket = HdTicket::create([
            'nomor' => 'TKT-DAMAN-20261211-010',
            'hd' => 'DAMAN',
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'draft',
            'data' => ['scOrder' => $order->sc_order, 'odpBaru' => 'ODP-KTM/012', 'alasanRevoke' => 'Pelurusan'],
        ]);

        $path = tempnam(sys_get_temp_dir(), 'gps').'.jpg';
        file_put_contents($path, $this->jpegDenganGps());

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.bukti', $tiket), [
                'jenis' => 'odp-terbuka',
                'foto' => new UploadedFile($path, 'odp.jpg', 'image/jpeg', null, true),
            ])
            ->assertSessionHasNoErrors();

        $bukti = $tiket->evidences()->where('jenis', 'odp-terbuka')->firstOrFail();
        $this->assertEqualsWithDelta(-6.9, (float) $bukti->lat, 0.000001);
        $this->assertEqualsWithDelta(109.6, (float) $bukti->lng, 0.000001);
        $this->assertSame('exif', $bukti->sumber_gps);
        $this->assertNotNull($bukti->foto_path);
    }

    public function test_koordinat_perangkat_disimpan_dan_foto_dilindungi(): void
    {
        $order = $this->order(['tahap' => 'pengerjaan']);
        $tiket = HdTicket::create([
            'nomor' => 'TKT-DAMAN-20261211-011',
            'hd' => 'DAMAN',
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'draft',
            'data' => ['scOrder' => $order->sc_order, 'odpBaru' => 'ODP-KTM/013', 'alasanRevoke' => 'Pelurusan'],
        ]);

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->post(route('lapangan.hd.bukti', $tiket), [
                'jenis' => 'odp-terbuka',
                'foto' => UploadedFile::fake()->image('odp.jpg'),
                'lat' => -7.01,
                'lng' => 110.02,
                'akurasi' => 12,
                'sumber_gps' => 'device',
            ])
            ->assertSessionHasNoErrors();

        $bukti = $tiket->evidences()->where('jenis', 'odp-terbuka')->firstOrFail();
        $this->assertEqualsWithDelta(-7.01, (float) $bukti->lat, 0.0000001);
        $this->assertSame('device', $bukti->sumber_gps);
        $this->assertSame(12, (int) $bukti->akurasi);

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('bukti.show', $bukti))
            ->assertOk();

        $this->actingAs($this->teknisiLain(), 'teknisi')
            ->get(route('bukti.show', $bukti))
            ->assertForbidden();

        $hd = User::create([
            'name' => 'Tim HD',
            'email' => 'hd4@uji.test',
            'peran' => 'operator',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        $this->actingAs($hd, 'kantor')
            ->get(route('bukti.show', $bukti))
            ->assertOk();
    }

    public function test_peran_hd_psb_dan_hd_daman_hanya_melihat_dan_memproses_antreannya(): void
    {
        $order = $this->order(['tahap' => 'pengerjaan']);

        $tiketPsb = HdTicket::create([
            'nomor' => 'TKT-PSB-20261215-101',
            'hd' => 'PSB',
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'terkirim',
            'data' => ['scOrder' => $order->sc_order],
        ]);

        $tiketLogic = HdTicket::create([
            'nomor' => 'TKT-LOGIC-20261215-101',
            'hd' => 'LOGIC',
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'diproses',
            'data' => ['scOrder' => $order->sc_order],
        ]);

        $tiketDaman = HdTicket::create([
            'nomor' => 'TKT-DAMAN-20261215-101',
            'hd' => 'DAMAN',
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'terkirim',
            'data' => ['scOrder' => $order->sc_order, 'odpBaru' => 'ODP-KTM/090', 'alasanRevoke' => 'Pelurusan'],
        ]);

        $tiketAlih = HdTicket::create([
            'nomor' => 'TKT-PSB-20261215-102',
            'hd' => 'PSB',
            'sc_order' => $order->sc_order,
            'order_id' => $order->id,
            'technician_id' => $this->teknisi->id,
            'status' => 'menunggu_daman',
            'data' => ['scOrder' => $order->sc_order],
            'catatan_psb' => 'Minta pelurusan lensa.',
            'dialihkan_daman_at' => now(),
        ]);

        $userPsb = User::create([
            'name' => 'Tim HD PSB',
            'email' => 'psb@uji.test',
            'peran' => 'hd_psb',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);
        $userDaman = User::create([
            'name' => 'Tim HD DAMAN',
            'email' => 'daman@uji.test',
            'peran' => 'hd_daman',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);

        // HD PSB hanya melihat tiket non-DAMAN yang sedang di tahap PSB.
        $this->actingAs($userPsb, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(function (Assert $page) use ($tiketPsb, $tiketLogic) {
                $nomor = collect($page->toArray()['props']['tickets'])->pluck('nomor')->sort()->values()->all();
                $this->assertSame(collect([$tiketPsb->nomor, $tiketLogic->nomor])->sort()->values()->all(), $nomor);
                $this->assertSame('psb', $page->toArray()['props']['tim']);
                $this->assertTrue($page->toArray()['props']['terbatas']);
            });

        // HD DAMAN hanya melihat tiket DAMAN langsung dan alihan dari PSB.
        $this->actingAs($userDaman, 'kantor')
            ->get(route('hd.index'))
            ->assertInertia(function (Assert $page) use ($tiketDaman, $tiketAlih) {
                $nomor = collect($page->toArray()['props']['tickets'])->pluck('nomor')->sort()->values()->all();
                $this->assertSame(collect([$tiketDaman->nomor, $tiketAlih->nomor])->sort()->values()->all(), $nomor);
                $this->assertSame('daman', $page->toArray()['props']['tim']);
                $this->assertTrue($page->toArray()['props']['terbatas']);
            });

        // Lintas tim ditolak di server, bukan hanya disembunyikan di UI.
        $this->actingAs($userPsb, 'kantor')
            ->post(route('hd.status', $tiketDaman), ['aksi' => 'ambil'])
            ->assertSessionHasErrors('aksi');
        $this->assertSame('terkirim', $tiketDaman->fresh()->status);

        $this->actingAs($userDaman, 'kantor')
            ->post(route('hd.status', $tiketPsb), ['aksi' => 'ambil'])
            ->assertSessionHasErrors('aksi');
        $this->assertSame('terkirim', $tiketPsb->fresh()->status);

        $this->actingAs($userDaman, 'kantor')
            ->post(route('hd.status', $tiketAlih), ['aksi' => 'minta_daman', 'catatan' => 'Coba alihkan ulang.'])
            ->assertSessionHasErrors('aksi');

        $this->actingAs($userPsb, 'kantor')
            ->post(route('hd.status', $tiketAlih), ['aksi' => 'selesai_daman', 'catatan' => 'Coba selesaikan DAMAN.'])
            ->assertSessionHasErrors('aksi');

        // Tim yang berhak tetap bisa memproses tiketnya.
        $this->actingAs($userDaman, 'kantor')
            ->post(route('hd.status', $tiketDaman), ['aksi' => 'ambil'])
            ->assertSessionHasNoErrors();
        $this->assertSame('diproses', $tiketDaman->fresh()->status);

        $this->actingAs($userPsb, 'kantor')
            ->post(route('hd.status', $tiketPsb), ['aksi' => 'ambil'])
            ->assertSessionHasNoErrors();
        $this->assertSame('diproses', $tiketPsb->fresh()->status);
    }

    public function test_teknisi_hanya_melihat_order_miliknya(): void
    {
        $milikSaya = $this->order();
        $this->order(['wonum' => 'WO-UJI-2', 'technician_id' => null]);

        $this->actingAs($this->teknisiUser, 'teknisi')
            ->get(route('lapangan.order'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Lapangan/Order')
                ->has('orders', 1)
                ->where('orders.0.wonum', $milikSaya->wonum)
            );
    }
}
