<?php

namespace Tests\Feature;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Sto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Kolom baru pada order: `hd` (jenis HD terakhir yang diajukan) dan
 * `foto_laporan_url` (tautan Foto & Laporan dari Data monitoring).
 */
class OrderKolomMonitoringTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function data(array $ubah = []): array
    {
        return array_merge([
            'wonum' => 'WO-UJI-9',
            'customer_name' => 'Pelanggan Uji',
        ], $ubah);
    }

    private function periksa(array $data)
    {
        return Validator::make($data, (new StoreOrderRequest)->rules());
    }

    public function test_jenis_hd_dibatasi_ke_yang_dikenal_skema(): void
    {
        $this->assertTrue($this->periksa($this->data(['hd' => 'DAMAN']))->passes());
        $this->assertTrue($this->periksa($this->data(['hd' => 'ASSURANCE']))->passes());

        $salah = $this->periksa($this->data(['hd' => 'PSB-X']));
        $this->assertTrue($salah->fails());
        $this->assertArrayHasKey('hd', $salah->errors()->toArray());
    }

    public function test_foto_laporan_harus_tautan_http(): void
    {
        $this->assertTrue($this->periksa($this->data([
            'foto_laporan_url' => 'https://drive.example.com/foto/laporan-1.jpg',
        ]))->passes());

        $salah = $this->periksa($this->data(['foto_laporan_url' => 'javascript:alert(1)']));
        $this->assertTrue($salah->fails());
        $this->assertArrayHasKey('foto_laporan_url', $salah->errors()->toArray());
    }

    public function test_sel_kosong_dan_strip_diubah_menjadi_null(): void
    {
        $permintaan = new class extends StoreOrderRequest
        {
            public function bersihkan(): void
            {
                $this->prepareForValidation();
            }
        };
        $permintaan->merge(['hd' => '-', 'foto_laporan_url' => '  ']);
        $permintaan->bersihkan();

        $this->assertNull($permintaan->input('hd'));
        $this->assertNull($permintaan->input('foto_laporan_url'));
    }

    public function test_kolom_tersimpan_dan_dibaca_kembali(): void
    {
        $sto = Sto::create(['kode' => 'KTM', 'nama' => 'Kebumen']);

        $order = Order::create([
            'wonum' => 'WO-UJI-10',
            'sto_id' => $sto->id,
            'customer_name' => 'Pelanggan Uji',
            'tahap' => 'pengerjaan',
            'hd' => 'PSB',
            'foto_laporan_url' => 'https://drive.example.com/foto/laporan-10.jpg',
        ]);

        $order->refresh();
        $this->assertSame('PSB', $order->hd);
        $this->assertSame('https://drive.example.com/foto/laporan-10.jpg', $order->foto_laporan_url);
    }
}
