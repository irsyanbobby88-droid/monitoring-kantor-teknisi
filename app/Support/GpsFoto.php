<?php

namespace App\Support;

/**
 * Membaca titik GPS dari EXIF foto lapangan.
 *
 * Foto dari kamera ponsel biasanya membawa GPS dalam bentuk derajat-menit-detik
 * beserta arah S/W. Titik ini dipakai bila teknisi tidak mengirim koordinat
 * perangkat, sehingga bukti foto tetap punya lokasi walau pengiriman manual
 * terlewat.
 */
final class GpsFoto
{
    /** @return array{lat: float, lng: float}|null */
    public static function dariBerkas(string $path): ?array
    {
        if (! function_exists('exif_read_data') || ! is_file($path)) {
            return null;
        }

        try {
            $exif = @exif_read_data($path, 'GPS', true);
        } catch (\Throwable) {
            return null;
        }

        return self::dariIfd(is_array($exif['GPS'] ?? null) ? $exif['GPS'] : []);
    }

    /**
     * Konversi blok GPS EXIF menjadi koordinat desimal.
     *
     * @param  array<string, mixed>  $gps
     * @return array{lat: float, lng: float}|null
     */
    public static function dariIfd(array $gps): ?array
    {
        $lat = self::koordinat($gps['GPSLatitude'] ?? null, $gps['GPSLatitudeRef'] ?? null);
        $lng = self::koordinat($gps['GPSLongitude'] ?? null, $gps['GPSLongitudeRef'] ?? null);

        if ($lat === null || $lng === null) {
            return null;
        }

        return ['lat' => $lat, 'lng' => $lng];
    }

    /** @param  mixed  $nilai  @param  mixed  $ref */
    private static function koordinat($nilai, $ref): ?float
    {
        if (! is_array($nilai) || count($nilai) < 3) {
            return null;
        }

        $bagian = array_map([self::class, 'kePecahan'], array_slice($nilai, 0, 3));
        if (in_array(null, $bagian, true)) {
            return null;
        }

        $desimal = $bagian[0] + $bagian[1] / 60 + $bagian[2] / 3600;
        $arah = strtoupper(trim((string) $ref));

        if (in_array($arah, ['S', 'W'], true)) {
            $desimal *= -1;
        }

        if (abs($desimal) < 0.0000001) {
            return null;
        }

        return round($desimal, 7);
    }

    /** Pecahan EXIF bisa berupa "1/1", angka, atau string desimal. */
    private static function kePecahan(mixed $nilai): ?float
    {
        if (is_int($nilai) || is_float($nilai)) {
            return (float) $nilai;
        }

        if (is_string($nilai)) {
            if (preg_match('#^(-?\d+)/(\d+)$#', trim($nilai), $cocok) && (int) $cocok[2] !== 0) {
                return (int) $cocok[1] / (int) $cocok[2];
            }

            if (is_numeric($nilai)) {
                return (float) $nilai;
            }
        }

        return null;
    }
}
