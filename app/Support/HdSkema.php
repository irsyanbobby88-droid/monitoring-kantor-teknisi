<?php

namespace App\Support;

/**
 * Satu sumber kebenaran untuk bentuk tiket HD.
 *
 * Empat jenis HD punya isian dan urutan bukti berbeda. Definisi ini dipakai
 * model untuk memeriksa kelengkapan bukti dan Form Request untuk menyusun
 * aturan validasi, supaya keduanya tidak pernah berbeda pendapat.
 */
final class HdSkema
{
    public const HD = ['PSB', 'ASSURANCE', 'LOGIC', 'DAMAN'];

    public const STATUS = [
        'draft', 'terkirim', 'diproses', 'menunggu_daman', 'diproses_daman',
        'kembali_psb', 'selesai', 'dibatalkan',
    ];

    /** Bukti khas tiket non-PSB, dipakai berurutan. */
    private const BUKTI_DASAR = [
        ['id' => 'odp-terbuka', 'judul' => 'ODP TERBUKA', 'jenis' => 'foto'],
        ['id' => 'odp-tertutup', 'judul' => 'ODP TERTUTUP', 'jenis' => 'foto'],
        ['id' => 'lokasi-odp', 'judul' => 'LOKASI ODP', 'jenis' => 'lokasi'],
        ['id' => 'hasil-valins', 'judul' => 'HASIL VALINS', 'jenis' => 'foto'],
    ];

    /** PSB memakai sepuluh langkah bukti. */
    private const BUKTI_PSB = [
        ['id' => 'odp-terbuka', 'judul' => 'ODP TERBUKA', 'jenis' => 'foto'],
        ['id' => 'odp-tertutup', 'judul' => 'ODP TERTUTUP', 'jenis' => 'foto'],
        ['id' => 'qr-odp', 'judul' => 'QR ODP', 'jenis' => 'foto'],
        ['id' => 'rumah-pelanggan', 'judul' => 'RUMAH PELANGGAN', 'jenis' => 'foto'],
        ['id' => 's-clamp', 'judul' => 'S-CLAMP', 'jenis' => 'foto'],
        ['id' => 'otp', 'judul' => 'OTP', 'jenis' => 'foto'],
        ['id' => 'valins', 'judul' => 'VALINS', 'jenis' => 'foto'],
        ['id' => 'ukur-jaringan', 'judul' => 'HASIL UKUR JARINGAN', 'jenis' => 'foto'],
        ['id' => 'lokasi-ont', 'judul' => 'LOKASI ONT', 'jenis' => 'lokasi'],
        ['id' => 'sn-ont', 'judul' => 'SN ONT', 'jenis' => 'foto'],
    ];

    /** Field wajib per HD. SC ORDER selalu wajib karena jadi kunci ke order. */
    private const WAJIB = [
        'PSB' => ['scOrder'],
        'ASSURANCE' => ['scOrder', 'noLayanan', 'gejala'],
        'LOGIC' => ['scOrder'],
        'DAMAN' => ['scOrder', 'odpBaru', 'alasanRevoke'],
    ];

    /**
     * Panjang maksimum tiap field isian. Field yang tidak ada di sini tetap
     * ditolak supaya data asing tidak masuk ke kolom JSON.
     */
    private const FIELD = [
        'scOrder' => 60, 'idValins' => 40, 'order' => 30, 'odp' => 100, 'port' => 20,
        'sisa' => 20, 'snOntLama' => 80, 'snOntBaru' => 80, 'stbId' => 80, 'ipCam' => 80,
        'wifiExt' => 80, 'dc' => 20, 'soc' => 20, 'precon' => 80, 'mitra' => 80,
        'teknisi' => 120, 'crew' => 80, 'bc' => 20, 'sclam' => 20, 'breket' => 20,
        'otp' => 20, 'prekso' => 40, 't7' => 20, 'assTiang' => 40, 'noLayanan' => 40,
        'gejala' => 1000, 'tindakan' => 1000, 'action' => 80, 'scLama' => 60,
        'scBaru' => 60, 'inManual' => 40, 'sto' => 20, 'an' => 120, 'noVoice1' => 40,
        'noVoice2' => 40, 'noInet' => 40, 'odpLama' => 100, 'odpBaru' => 100,
        'snLama' => 80, 'snBaru' => 80, 'trouble' => 1000, 'portBaru' => 20,
        'alasanRevoke' => 500,
    ];

    /** @return list<array{id: string, judul: string, jenis: string}> */
    public static function bukti(string $hd): array
    {
        return $hd === 'PSB' ? self::BUKTI_PSB : self::BUKTI_DASAR;
    }

    /** @return list<string> */
    public static function idBukti(string $hd): array
    {
        return array_column(self::bukti($hd), 'id');
    }

    public static function jenisBukti(string $hd, string $id): ?string
    {
        foreach (self::bukti($hd) as $item) {
            if ($item['id'] === $id) {
                return $item['jenis'];
            }
        }

        return null;
    }

    /**
     * Nama bukti yang masih kurang dari daftar id yang sudah terkumpul.
     *
     * @param  list<string>  $terkumpul
     * @return list<string>
     */
    public static function buktiKurang(string $hd, array $terkumpul): array
    {
        return array_values(array_diff(self::idBukti($hd), array_unique($terkumpul)));
    }

    /**
     * Field yang ditampilkan pada formulir tiap HD, berurutan seperti di
     * lapangan. Isian di luar daftar ini tidak ditampilkan walau dikenal.
     */
    private const FIELD_HD = [
        'PSB' => [
            'idValins', 'order', 'scOrder', 'odp', 'port', 'sisa', 'snOntLama',
            'snOntBaru', 'stbId', 'ipCam', 'wifiExt', 'dc', 'soc', 'precon',
            'mitra', 'teknisi', 'crew', 'bc', 'sclam', 'breket', 'otp', 'prekso',
            't7', 'assTiang',
        ],
        'LOGIC' => [
            'scOrder', 'action', 'scLama', 'scBaru', 'inManual', 'sto', 'an',
            'noVoice1', 'noVoice2', 'noInet', 'odpLama', 'odpBaru', 'bc', 'port',
            'snLama', 'snBaru', 'stbId', 'trouble',
        ],
        'DAMAN' => ['scOrder', 'odpLama', 'crew', 'odpBaru', 'portBaru', 'alasanRevoke'],
    ];

    /** @return list<string> */
    public static function fieldHd(string $hd): array
    {
        return self::FIELD_HD[$hd] ?? [];
    }

    /** Field yang diisi beberapa baris (textarea) pada formulir. */
    public static function multiline(): array
    {
        return ['gejala', 'tindakan', 'trouble', 'alasanRevoke'];
    }

    /** @return list<string> */
    public static function fieldWajib(string $hd): array
    {
        return self::WAJIB[$hd] ?? [];
    }

    /** @return array<string, int> */
    public static function field(): array
    {
        return self::FIELD;
    }

    /**
     * Aturan validasi isian formulir untuk satu HD.
     *
     * @return array<string, list<string>>
     */
    public static function aturanData(string $hd): array
    {
        $aturan = [];
        foreach (self::FIELD as $kunci => $maks) {
            $wajib = in_array($kunci, self::fieldWajib($hd), true);
            $aturan["data.{$kunci}"] = $wajib
                ? ['required', 'string', 'max:'.$maks]
                : ['nullable', 'string', 'max:'.$maks];
        }

        return $aturan;
    }
}
