<?php

namespace Tests\Feature;

use App\Models\Odp;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Unggah master ODP (.xls berupa tabel HTML) di halaman Unggah data. */
class UnggahOdpTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@odp.test',
            'peran' => 'admin',
            'aktif' => true,
            'password' => 'rahasia123',
        ]);
    }

    private function berkasOdp(string $isiTambahan = ''): UploadedFile
    {
        $html = '<table border="1"><thead><tr>'
            .'<th>STO</th><th>ODP_INDEX</th><th>ODP_NAME</th><th>LATITUDE</th><th>LONGITUDE</th><th>STATUS</th>'
            .'</tr></thead><tbody>'
            .'<tr><td>BDY</td><td>OTB-BDY-FF/001</td><td>TAMBAHREJOBANDAR</td><td>-7.023969968818898</td><td>109.786799983624</td><td>BLACK</td></tr>'
            .'<tr><td>BDY</td><td>OTB-BDY-FB/065</td><td>OTB-BDY-FB/065</td><td>-7.078439796365458</td><td>109.8605362174273</td><td>BLACK</td></tr>'
            .$isiTambahan
            .'</tbody></table>';

        return UploadedFile::fake()->createWithContent('Detil_BLACK_BDY.xls', $html);
    }

    public function test_admin_bisa_mengunggah_master_odp(): void
    {
        $this->actingAs($this->admin(), 'kantor')
            ->post(route('upload.store'), ['berkas' => $this->berkasOdp(), 'sumber' => 'odp'])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(2, Odp::count());
        $odp = Odp::where('kode', 'OTB-BDY-FF/001')->firstOrFail();
        $this->assertSame('TAMBAHREJOBANDAR', $odp->nama);
        $this->assertSame('BDY', $odp->sto);
        $this->assertEqualsWithDelta(-7.02397, (float) $odp->lat, 0.0001);
        $this->assertSame('BLACK', $odp->data['STATUS']);
    }

    public function test_unggah_ulang_melewati_kode_yang_sudah_ada_kecuali_perbarui(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'kantor')
            ->post(route('upload.store'), ['berkas' => $this->berkasOdp(), 'sumber' => 'odp']);

        $this->actingAs($admin, 'kantor')
            ->post(route('upload.store'), [
                'berkas' => $this->berkasOdp('<tr><td>BDY</td><td>OTB-BDY-FF/001</td><td>NAMA BARU</td><td>-7.1</td><td>109.8</td><td>GREEN</td></tr>'),
                'sumber' => 'odp',
            ]);

        $this->assertSame(2, Odp::count());
        $this->assertSame('TAMBAHREJOBANDAR', Odp::where('kode', 'OTB-BDY-FF/001')->value('nama'));

        $this->actingAs($admin, 'kantor')
            ->post(route('upload.store'), [
                'berkas' => $this->berkasOdp('<tr><td>BDY</td><td>OTB-BDY-FF/001</td><td>NAMA BARU</td><td>-7.1</td><td>109.8</td><td>GREEN</td></tr>'),
                'sumber' => 'odp',
                'perbarui' => true,
            ]);

        $this->assertSame(2, Odp::count());
        $this->assertSame('NAMA BARU', Odp::where('kode', 'OTB-BDY-FF/001')->value('nama'));
    }

    public function test_unggah_ulang_data_sama_persis_menimpa_dan_dihitung_duplikat(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'kantor')
            ->post(route('upload.store'), ['berkas' => $this->berkasOdp(), 'sumber' => 'odp']);

        $sebelum = Odp::where('kode', 'OTB-BDY-FF/001')->firstOrFail()->updated_at;
        $this->travel(5)->minutes();

        $this->actingAs($admin, 'kantor')
            ->post(route('upload.store'), ['berkas' => $this->berkasOdp(), 'sumber' => 'odp'])
            ->assertRedirect()
            ->assertSessionHas('unggah_detail', fn (array $d) => $d['duplikat'] === 2
                && $d['dilewati'] === 0
                && $d['baru'] === 0
                && $d['diperbarui'] === 0);

        $this->assertSame(2, Odp::count());
        $sesudah = Odp::where('kode', 'OTB-BDY-FF/001')->firstOrFail();
        $this->assertTrue($sesudah->updated_at->greaterThan($sebelum));
        $this->assertSame('TAMBAHREJOBANDAR', $sesudah->nama);
    }

    public function test_halaman_unggah_menampilkan_review_data_terbaru(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'kantor')
            ->post(route('upload.store'), ['berkas' => $this->berkasOdp(), 'sumber' => 'odp']);

        Order::create([
            'wonum' => 'WO-REVIEW-1',
            'customer_name' => 'PT Review',
            'sumber' => 'BIMA',
            'tahap' => 'terkirim',
        ]);

        $this->actingAs($admin, 'kantor')
            ->get(route('upload.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Unggah/Index')
                ->where('ringkasan.bima', 1)
                ->where('ringkasan.odp', 2)
                ->has('review', 3)
                ->where('review.0.jenis', 'BIMA')
            );
    }
}
