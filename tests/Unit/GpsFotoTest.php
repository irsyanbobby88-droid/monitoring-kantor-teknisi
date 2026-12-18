<?php

namespace Tests\Unit;

use App\Support\GpsFoto;
use PHPUnit\Framework\TestCase;

class GpsFotoTest extends TestCase
{
    public function test_koordinat_derajat_menit_detik_dibaca_dengan_arah(): void
    {
        $hasil = GpsFoto::dariIfd([
            'GPSLatitude' => ['6/1', '54/1', '0/1'],
            'GPSLatitudeRef' => 'S',
            'GPSLongitude' => ['109/1', '36/1', '0/1'],
            'GPSLongitudeRef' => 'E',
        ]);

        $this->assertNotNull($hasil);
        $this->assertEqualsWithDelta(-6.9, $hasil['lat'], 0.0000001);
        $this->assertEqualsWithDelta(109.6, $hasil['lng'], 0.0000001);
    }

    public function test_arah_barat_menghasilkan_longitude_negatif(): void
    {
        $hasil = GpsFoto::dariIfd([
            'GPSLatitude' => [6.9, 0, 0],
            'GPSLatitudeRef' => 'N',
            'GPSLongitude' => ['109/1', '36/1', '0/1'],
            'GPSLongitudeRef' => 'W',
        ]);

        $this->assertNotNull($hasil);
        $this->assertGreaterThan(0, $hasil['lat']);
        $this->assertLessThan(0, $hasil['lng']);
    }

    public function test_data_tidak_lengkap_atau_nol_ditolak(): void
    {
        $this->assertNull(GpsFoto::dariIfd([]));
        $this->assertNull(GpsFoto::dariIfd([
            'GPSLatitude' => ['6/1', '54/1', '0/1'],
            'GPSLatitudeRef' => 'S',
        ]));
        $this->assertNull(GpsFoto::dariIfd([
            'GPSLatitude' => ['0/1', '0/1', '0/1'],
            'GPSLatitudeRef' => 'N',
            'GPSLongitude' => ['0/1', '0/1', '0/1'],
            'GPSLongitudeRef' => 'E',
        ]));
        $this->assertNull(GpsFoto::dariIfd([
            'GPSLatitude' => ['6/0', 'x', 'y'],
            'GPSLatitudeRef' => 'S',
            'GPSLongitude' => ['109/1', '36/1', '0/1'],
            'GPSLongitudeRef' => 'E',
        ]));
    }
}
