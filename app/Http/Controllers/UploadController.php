<?php

namespace App\Http\Controllers;

use App\Models\Odp;
use App\Models\Order;
use App\Models\Sto;
use App\Models\Technician;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Unggah Data monitoring (CSV/TSV) ke tabel orders.
 * Header mengikuti berkas BIMA/KPRO lama: WONUM wajib; kolom lain dipetakan
 * bila ada (Workorder, Status, STO, CUSTOMERNAME, SCORDERNO, SERVICENUM,
 * PACKAGE_NAME, CHIEF_NAME, ENGINEERMEMO, LATITUDE_IND, LONGITUDE_IND, dst.).
 */
class UploadController extends Controller
{
    public function index(Request $request): Response
    {
        set_time_limit(0);
        $detailMode = $request->query('detail');
        $modeValid = in_array($detailMode, ['baru', 'duplikat', 'dilewati', 'diperbarui', 'tanpa-odp'], true) ? $detailMode : null;

        $orders = Order::query()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'wonum', 'customer_name', 'odp', 'sumber', 'tahap', 'updated_at']);

        $odps = Odp::query()
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get(['id', 'kode', 'nama', 'sto', 'updated_at']);

        $unggahTerakhir = Cache::get('upload.last_detail');

        // Halaman detail "tanpa ODP" butuh daftar lengkap (bukan hanya 50).
        $limitTanpaOdp = $modeValid === 'tanpa-odp' ? 500 : 50;
        $tanpaOdp = Order::query()
            ->where(function ($q) { $q->whereNull('odp')->orWhere('odp', ''); })
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit($limitTanpaOdp)
            ->get(['id', 'wonum', 'customer_name', 'sumber', 'sc_order', 'updated_at']);

        $jumlahTanpaOdp = Order::query()
            ->where(function ($q) { $q->whereNull('odp')->orWhere('odp', ''); })
            ->count();

        // Gabungkan order (BIMA/KPRO) dan master ODP untuk ditinjau ulang
        // setelah unggah: data terbaru dari ketiga sumber tampil berdampingan.
        $review = collect()
            ->merge($orders->map(fn (Order $o) => [
                'kunci' => 'order-'.$o->id,
                'jenis' => in_array($o->sumber, ['BIMA', 'KPRO'], true) ? $o->sumber : 'ORDER',
                'kode' => $o->wonum,
                'nama' => $o->customer_name,
                'keterangan' => $o->odp ?: '—',
                'waktu' => $o->updated_at,
            ]))
            ->merge($odps->map(fn (Odp $d) => [
                'kunci' => 'odp-'.$d->id,
                'jenis' => 'ODP',
                'kode' => $d->kode,
                'nama' => $d->nama,
                'keterangan' => $d->sto ?: '—',
                'waktu' => $d->updated_at,
            ]))
            ->sortByDesc(fn (array $baris) => $baris['waktu']?->getTimestamp() ?? 0)
            ->take(8)
            ->map(fn (array $baris) => array_merge($baris, [
                'waktu' => $baris['waktu']?->format('d/m/Y H:i'),
            ]))
            ->values();

        return Inertia::render('Unggah/Index', [
            'review' => $review,
            'ringkasan' => [
                'bima' => Order::where('sumber', 'BIMA')->count(),
                'kpro' => Order::where('sumber', 'KPRO')->count(),
                'odp' => Odp::count(),
            ],
            'unggahTerakhir' => $unggahTerakhir,
            'tanpaOdp' => $tanpaOdp->map(fn (Order $o) => [
                'id' => $o->id,
                'wonum' => $o->wonum,
                'customer_name' => $o->customer_name,
                'sumber' => $o->sumber,
                'sc_order' => $o->sc_order,
                'updated_at' => $o->updated_at?->format('d/m/Y H:i'),
            ])->values(),
            'jumlahTanpaOdp' => $jumlahTanpaOdp,
            'detailMode' => $modeValid,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Unggah bisa memuat ribuan baris; jangan dibatasi waktu eksekusi default.
        set_time_limit(0);
        ini_set('memory_limit', '512M');
        $request->validate([
            'berkas' => [
                'required',
                'file',
                'max:10240',
                // Berkas .xls dari sumber ODP sebenarnya tabel HTML, jadi MIME
                // tidak bisa diandalkan; validasi lewat ekstensi berkas.
                function (string $attribute, $value, \Closure $fail) {
                    $ext = strtolower((string) $value->getClientOriginalExtension());
                    if (! in_array($ext, ['csv', 'txt', 'tsv', 'xlsx', 'xls'], true)) {
                        $fail('Berkas harus berformat CSV, TSV, XLS, atau XLSX.');
                    }
                },
            ],
            'perbarui' => ['sometimes', 'boolean'],
            'sumber' => ['sometimes', 'string', 'in:bima,kpro,odp'],
        ], [
            'berkas.required' => 'Pilih berkas CSV/TSV/XLS/XLSX terlebih dahulu.',
            'berkas.max' => 'Ukuran berkas maksimal 10 MB.',
            'sumber.in' => 'Sumber data tidak dikenali.',
        ]);

        $sumber = match ($request->input('sumber')) {
            'bima' => 'BIMA',
            'kpro' => 'KPRO',
            'odp' => 'ODP',
            default => 'unggah',
        };

        $path = $request->file('berkas')->getRealPath();
        $ekstensi = strtolower((string) $request->file('berkas')->getClientOriginalExtension());

        try {
            [$header, $rows] = $this->bacaBerkas($path, $ekstensi);
        } catch (\Throwable $e) {
            return back()->with('galat', $e->getMessage());
        }

        $kunci = array_map(fn ($h) => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $h)), $header);

        if ($sumber === 'ODP') {
            return $this->simpanOdp($header, $kunci, $rows, (bool) $request->boolean('perbarui'));
        }

        $perlu = ['WORKORDER', 'WONUM'];
        if (! array_intersect($kunci, $perlu)) {
            return back()->with('galat', 'Kolom WONUM/Workorder tidak ada di berkas.');
        }

        $peta = [
            'wonum' => ['WONUM', 'WORKORDER'],
            'customer_name' => ['CUSTOMERNAME', 'CUSTOMER_NAME', 'NAMA_PELANGGAN'],
            'package_name' => ['PACKAGE_NAME', 'PACKAGENAME', 'PRODUCTNAME'],
            'sc_order' => ['SCORDERNO', 'SC_ORDER', 'SCORDERNOTRACKIDCSRMNO'],
            'service_num' => ['SERVICENUM', 'SERVICE_NUM', 'SERVICENO', 'SERVICENUMBER'],
            'odp' => ['ODP', 'ODPCODE', 'ODPNAME'],
            'lat_odp' => ['LATITUDE_IND', 'LATITUDEINS', 'LAT_ODP', 'LATITUDE'],
            'lng_odp' => ['LONGITUDE_IND', 'LONGITUDEINS', 'LONG_ODP', 'LONGITUDE'],
            'engineer_memo' => ['ENGINEERMEMO', 'ENGINEER_MEMO'],
            'status_bima' => ['STATUS'],
            'sto_kode' => ['STO', 'STONAME', 'WORKZONE'],
            'technician_nama' => ['CHIEF_NAME', 'TEKNISI'],
        ];
        $indeks = [];
        foreach ($peta as $field => $aliases) {
            foreach ($aliases as $alias) {
                $pos = array_search(strtoupper($alias), $kunci, true);
                if ($pos !== false) {
                    $indeks[$field] = $pos;
                    break;
                }
            }
        }

        $perbarui = (bool) $request->boolean('perbarui');
        $kolomMentah = match ($sumber) {
            'BIMA' => 'data_bima',
            'KPRO' => 'data_kpro',
            default => null,
        };
        $masuk = 0;
        $baru = 0;
        $diperbarui = 0;
        $lewati = 0;
        $duplikat = 0;
        $dilewatiBaris = [];
        $baruBaris = [];
        $duplikatBaris = [];
        $diperbaruiBaris = [];
        $batasDaftar = 200;
        $catatDilewati = function (array $baris) use (&$dilewatiBaris, $batasDaftar): void {
            if (count($dilewatiBaris) < $batasDaftar) {
                $dilewatiBaris[] = $baris;
            }
        };
        $catatBaru = function (array $baris) use (&$baruBaris, $batasDaftar): void {
            if (count($baruBaris) < $batasDaftar) {
                $baruBaris[] = $baris;
            }
        };
        $catatDuplikat = function (array $baris) use (&$duplikatBaris, $batasDaftar): void {
            if (count($duplikatBaris) < $batasDaftar) {
                $duplikatBaris[] = $baris;
            }
        };
        $catatDiperbarui = function (array $baris) use (&$diperbaruiBaris, $batasDaftar): void {
            if (count($diperbaruiBaris) < $batasDaftar) {
                $diperbaruiBaris[] = $baris;
            }
        };
        $stoCache = Sto::pluck('id', 'kode')->all();
        $teknisiId = Technician::pluck('id', 'nama')->all();
        $orderCache = Order::all()->keyBy('wonum');

        $buatSto = function (string $kode) use (&$stoCache): int {
            $kode = trim($kode);
            if (isset($stoCache[$kode])) return (int) $stoCache[$kode];
            $sto = Sto::create(['kode' => $kode, 'nama' => $kode]);
            $stoCache[$kode] = $sto->id;
            return $sto->id;
        };

        $terkorelasi = 0;

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                $ambil = function (string $field) use ($row, $indeks): ?string {
                    if (! isset($indeks[$field])) return null;
                    $v = trim((string) ($row[$indeks[$field]] ?? ''));
                    return $v === '' || $v === '-' ? null : $v;
                };

                $wonum = $ambil('wonum');
                if (! $wonum) { $lewati++; $catatDilewati(['kode' => '—', 'nama' => $ambil('customer_name') ?? '—', 'alasan' => 'Tanpa kode/WONUM']); continue; }
                $wonum = mb_substr($wonum, 0, 40);

                // Simpan baris mentah (seluruh kolom Excel) untuk sumber ini.
                $mentah = [];
                if ($kolomMentah) {
                    foreach ($header as $i => $judul) {
                        $k = $kunci[$i] ?? null;
                        if (! $k) continue;
                        $v = trim((string) ($row[$i] ?? ''));
                        if ($v === '' || $v === '-') continue;
                        $mentah[$k] = $v;
                    }
                }

                // Potong nilai agar tidak melebihi batas kolom database.
                $potong = fn (?string $v, int $max): ?string => $v === null ? null : mb_substr($v, 0, $max);

                $data = [
                    'wonum' => $wonum,
                    'customer_name' => $potong($ambil('customer_name'), 150) ?? '(tanpa nama)',
                    'package_name' => $potong($ambil('package_name'), 80),
                    'sc_order' => $potong($ambil('sc_order'), 255),
                    'service_num' => $potong($ambil('service_num'), 40),
                    'odp' => $potong($ambil('odp'), 100),
                    'status_bima' => $potong($ambil('status_bima'), 30),
                    'engineer_memo' => $ambil('engineer_memo'),
                    'sumber' => $sumber,
                ];
                $stoKode = $ambil('sto_kode');
                if ($stoKode) $data['sto_id'] = $buatSto(mb_substr($stoKode, 0, 10));
                $namaTek = $ambil('technician_nama');
                if ($namaTek && isset($teknisiId[$namaTek])) $data['technician_id'] = $teknisiId[$namaTek];
                $lat = $ambil('lat_odp');
                if ($lat !== null && is_numeric(str_replace(',', '.', $lat))) $data['lat_odp'] = str_replace(',', '.', $lat);
                $lng = $ambil('lng_odp');
                if ($lng !== null && is_numeric(str_replace(',', '.', $lng))) $data['lng_odp'] = str_replace(',', '.', $lng);

                // Korelasi BIMA <-> KPRO: isi ODP yang kosong dari baris lain
                // yang punya WONUM atau SCORDERNO sama.
                if (empty($data['odp'])) {
                    $odpCocok = $this->cariOdpKorelasi($wonum, $data['sc_order'] ?? null);
                    if ($odpCocok) {
                        $data['odp'] = $odpCocok;
                        $terkorelasi++;
                    }
                }

                $orderAda = $orderCache->get($wonum);
                $ada = $orderAda !== null;

                // Data yang sama persis dengan baris tersimpan tetap ditimpa
                // dan dihitung sebagai duplikat, bukan dilewati.
                if ($ada) {
                    $banding = $data;
                    if ($kolomMentah) $banding[$kolomMentah] = $mentah;
                    if ($this->samaBaris($banding, $orderAda->only(array_keys($banding)))) {
                        $orderAda->update($banding);
                        $orderAda->touch();
                        $duplikat++;
                        $catatDuplikat(['kode' => $wonum, 'nama' => $data['customer_name'] ?? '—', 'alasan' => 'Data sama persis']);
                        $masuk++;
                        continue;
                    }
                }

                if ($ada && ! $perbarui) {
                    // Tetap simpan data mentah sumber & isi ODP kosong pada baris existing.
                    if ($kolomMentah) $orderAda->update([$kolomMentah => $mentah]);
                    if (! empty($data['odp'])) {
                        $terisi = Order::where('wonum', $wonum)
                            ->where(function ($q) { $q->whereNull('odp')->orWhere('odp', ''); })
                            ->update(['odp' => $data['odp']]);
                        if ($terisi > 0) $terkorelasi += $terisi;
                    }
                    $lewati++;
                    $catatDilewati(['kode' => $wonum, 'nama' => $data['customer_name'] ?? '—', 'alasan' => 'Kode/WONUM sudah ada']);
                    continue;
                }
                if ($ada) {
                    // Jangan menimpa ODP yang sudah ada dengan kosong.
                    if (empty($data['odp'])) unset($data['odp']);
                    if ($kolomMentah) $data[$kolomMentah] = $mentah;
                    $orderAda->update($data);
                    $diperbarui++;
                    $catatDiperbarui(['kode' => $wonum, 'nama' => $data['customer_name'] ?? '—', 'alasan' => 'Data diperbarui']);
                } else {
                    if ($kolomMentah) $data[$kolomMentah] = $mentah;
                    $orderBaru = Order::create($data + ['tahap' => 'terkirim']);
                    $orderCache->put($wonum, $orderBaru);
                    $baru++;
                    $catatBaru(['kode' => $wonum, 'nama' => $data['customer_name'] ?? '—', 'alasan' => 'Data baru']);
                }

                // Jika baris ini punya ODP, lengkapi order lain yang ODP-nya kosong
                // dengan WONUM/SCORDERNO sama (korelasi dua arah).
                if (! empty($data['odp'])) {
                    $terkorelasi += $this->isiOdpKePasangan($wonum, $data['sc_order'] ?? null, $data['odp']);
                }

                $masuk++;
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('galat', 'Unggah gagal: '.$e->getMessage());
        }

        $pesan = "Unggah berhasil: {$baru} baris baru, {$diperbarui} baris diperbarui, {$duplikat} duplikat ditimpa, {$lewati} dilewati.";
        if ($terkorelasi > 0) $pesan .= " {$terkorelasi} ODP dikorelasikan (BIMA↔KPRO).";

        Cache::put('upload.last_detail', [
            'pesan' => $pesan,
            'waktu' => now()->format('d/m/Y H:i'),
            'detail' => [
                'baru' => $baru,
                'diperbarui' => $diperbarui,
                'duplikat' => $duplikat,
                'dilewati' => $lewati,
                'terkorelasi' => $terkorelasi,
                'dilewati_baris' => $dilewatiBaris,
                'dilewati_total' => $lewati,
                'baru_baris' => $baruBaris,
                'duplikat_baris' => $duplikatBaris,
                'diperbarui_baris' => $diperbaruiBaris,
            ],
        ], now()->addDays(30));

        return back()
            ->with('sukses', $pesan)
            ->with('unggah_detail', [
                'baru' => $baru,
                'diperbarui' => $diperbarui,
                'duplikat' => $duplikat,
                'dilewati' => $lewati,
                'terkorelasi' => $terkorelasi,
                'dilewati_baris' => $dilewatiBaris,
                'baru_baris' => $baruBaris,
                'duplikat_baris' => $duplikatBaris,
                'diperbarui_baris' => $diperbaruiBaris,
            ]);
    }

    /**
     * Simpan berkas master ODP. Header bervariasi, jadi kolom umum (kode,
     * nama, STO, koordinat) dideteksi lewat alias; seluruh kolom mentah
     * disimpan di `data`.
     */
    protected function simpanOdp(array $header, array $kunci, array $rows, bool $perbarui): RedirectResponse
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');
        $alias = [
            'kode' => ['ODPINDEX', 'KODEODP', 'ODPCODE', 'ODPID', 'IDODP', 'KODE', 'CODE', 'ODP', 'ODPNAME', 'NAMAODP'],
            'nama' => ['ODPNAME', 'NAMAODP', 'NAMA', 'NAME', 'LOKASI'],
            'sto' => ['STO', 'STONAME', 'KODESTO', 'WORKZONE'],
            'lat' => ['LATITUDE', 'LAT', 'LATITUDEODP', 'LATODP', 'LATITUDEIND', 'LATITUDEINS'],
            'lng' => ['LONGITUDE', 'LNG', 'LONG', 'LONGITUDEODP', 'LONGODP', 'LONGITUDEIND', 'LONGITUDEINS'],
        ];
        $indeks = [];
        foreach ($alias as $field => $daftar) {
            foreach ($daftar as $nama) {
                $pos = array_search($nama, $kunci, true);
                if ($pos !== false) {
                    $indeks[$field] = $pos;
                    break;
                }
            }
        }

        if (! isset($indeks['kode']) && ! isset($indeks['nama'])) {
            return back()->with('galat', 'Kolom kode atau nama ODP tidak ditemukan di berkas.');
        }

        $baru = 0;
        $diperbarui = 0;
        $lewati = 0;
        $lewatiKosong = 0;
        $lewatiAda = 0;
        $duplikat = 0;
        $dilewatiBaris = [];
        $baruBaris = [];
        $duplikatBaris = [];
        $diperbaruiBaris = [];
        $batasDaftar = 200;
        $catatDilewati = function (array $baris) use (&$dilewatiBaris, $batasDaftar): void {
            if (count($dilewatiBaris) < $batasDaftar) {
                $dilewatiBaris[] = $baris;
            }
        };
        $catatBaru = function (array $baris) use (&$baruBaris, $batasDaftar): void {
            if (count($baruBaris) < $batasDaftar) {
                $baruBaris[] = $baris;
            }
        };
        $catatDuplikat = function (array $baris) use (&$duplikatBaris, $batasDaftar): void {
            if (count($duplikatBaris) < $batasDaftar) {
                $duplikatBaris[] = $baris;
            }
        };
        $catatDiperbarui = function (array $baris) use (&$diperbaruiBaris, $batasDaftar): void {
            if (count($diperbaruiBaris) < $batasDaftar) {
                $diperbaruiBaris[] = $baris;
            }
        };
        $potong = fn (?string $v, int $max): ?string => $v === null ? null : mb_substr($v, 0, $max);
        // Kode (ODP_INDEX) seperti "FE/D01/065.01" dipakai ulang di banyak
        // STO, jadi identitas ODP tidak boleh hanya kode: gabungkan dengan STO
        // (atau nama bila STO kosong) agar ODP dari STO berbeda tidak saling
        // menimpa/saling melewati saat unggah berkas gabungan.
        $odpCache = Odp::all()->keyBy(fn (Odp $o) => $o->kode.'|'.($o->sto ?: $o->nama));
        $angka = function (?string $v): ?string {
            if ($v === null) return null;
            $v = str_replace(',', '.', $v);
            return is_numeric($v) ? $v : null;
        };

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                $ambil = function (string $field) use ($row, $indeks): ?string {
                    if (! isset($indeks[$field])) return null;
                    $v = trim((string) ($row[$indeks[$field]] ?? ''));
                    return $v === '' || $v === '-' ? null : $v;
                };

                $kode = $ambil('kode') ?? $ambil('nama');
                if (! $kode) { $lewatiKosong++; $lewati++; $catatDilewati(['kode' => '—', 'nama' => '—', 'alasan' => 'Tanpa kode']); continue; }
                $kode = $potong($kode, 100);

                $mentah = [];
                foreach ($header as $i => $judul) {
                    $k = $kunci[$i] ?? null;
                    if (! $k) continue;
                    $v = trim((string) ($row[$i] ?? ''));
                    if ($v === '' || $v === '-') continue;
                    $mentah[$k] = $v;
                }

                $data = [
                    'kode' => $kode,
                    'nama' => $potong($ambil('nama') ?? $ambil('kode'), 150),
                    'sto' => $potong($ambil('sto'), 20),
                    'lat' => $angka($ambil('lat')),
                    'lng' => $angka($ambil('lng')),
                    'data' => $mentah,
                ];

                $kunciCache = $kode.'|'.($data['sto'] ?: ($data['nama'] ?? ''));
                $odp = $odpCache->get($kunciCache);
                if ($odp) {
                    // Data yang sama persis tetap ditimpa dan dihitung duplikat.
                    if ($this->samaBaris($data, $odp->only(array_keys($data)))) {
                        $odp->update($data);
                        $odp->touch();
                        $duplikat++;
                        $catatDuplikat(['kode' => $kode, 'nama' => $data['nama'] ?? '—', 'alasan' => 'Data sama persis']);
                        continue;
                    }
                    if (! $perbarui) { $lewatiAda++; $lewati++; $catatDilewati(['kode' => $kode, 'nama' => $data['nama'] ?? '—', 'alasan' => 'Kode sudah ada']); continue; }
                    $odp->update($data);
                    $diperbarui++;
                    $catatDiperbarui(['kode' => $kode, 'nama' => $data['nama'] ?? '—', 'alasan' => 'Data diperbarui']);
                } else {
                    $odpBaru = Odp::create($data);
                    $odpCache->put($kunciCache, $odpBaru);
                    $baru++;
                    $catatBaru(['kode' => $kode, 'nama' => $data['nama'] ?? '—', 'alasan' => 'Data baru']);
                }
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('galat', 'Unggah gagal: '.$e->getMessage());
        }

        $pesanOdp = "Unggah berhasil: {$baru} ODP baru, {$diperbarui} ODP diperbarui, {$duplikat} duplikat ditimpa, {$lewati} dilewati ({$lewatiKosong} tanpa kode, {$lewatiAda} kode sudah ada).";
        Cache::put('upload.last_detail', [
            'pesan' => $pesanOdp,
            'waktu' => now()->format('d/m/Y H:i'),
            'detail' => [
                'baru' => $baru,
                'diperbarui' => $diperbarui,
                'duplikat' => $duplikat,
                'dilewati' => $lewati,
                'dilewati_tanpa_kode' => $lewatiKosong,
                'dilewati_kode_ada' => $lewatiAda,
                'terkorelasi' => 0,
                'dilewati_baris' => $dilewatiBaris,
                'dilewati_total' => $lewati,
                'baru_baris' => $baruBaris,
                'duplikat_baris' => $duplikatBaris,
                'diperbarui_baris' => $diperbaruiBaris,
            ],
        ], now()->addDays(30));

        return back()
            ->with('sukses', $pesanOdp)
            ->with('unggah_detail', [
                'baru' => $baru,
                'diperbarui' => $diperbarui,
                'duplikat' => $duplikat,
                'dilewati' => $lewati,
                'terkorelasi' => 0,
                'dilewati_baris' => $dilewatiBaris,
                'baru_baris' => $baruBaris,
                'duplikat_baris' => $duplikatBaris,
                'diperbarui_baris' => $diperbaruiBaris,
                'baru_baris' => $baruBaris,
                'duplikat_baris' => $duplikatBaris,
            ]);
    }

    /**
     * Bandingkan baris baru dengan data tersimpan. Nilai dinormalkan (angka
     * koordinat dibulatkan 7 desimal mengikuti kolom decimal:7) dan array
     * data mentah dibandingkan per kunci.
     */
    protected function samaBaris(array $baru, array $lama): bool
    {
        foreach ($baru as $kolom => $nilai) {
            $lamaNilai = $lama[$kolom] ?? null;
            if (! $this->samaNilai($nilai, $lamaNilai)) {
                return false;
            }
        }

        return true;
    }

    protected function samaNilai($a, $b): bool
    {
        if (is_array($a) || is_array($b)) {
            $a = is_array($a) ? $a : [];
            $b = is_array($b) ? $b : [];
            if (count($a) !== count($b)) return false;
            foreach ($a as $k => $v) {
                if (! array_key_exists($k, $b) || ! $this->samaNilai($v, $b[$k])) return false;
            }
            return true;
        }
        $norm = function ($v): string {
            if ($v === null) return '';
            $v = trim((string) $v);
            if ($v !== '' && is_numeric($v)) {
                return rtrim(rtrim(number_format((float) $v, 7, '.', ''), '0'), '.');
            }
            return $v;
        };

        return $norm($a) === $norm($b);
    }

    /**
     * Korelasi manual seluruh data: lengkapi ODP kosong dari order lain yang
     * punya SCORDERNO sama (BIMA <-> KPRO).
     */
    public function korelasi(): RedirectResponse
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');
        $terkorelasi = 0;
        $orders = Order::whereNotNull('odp')->where('odp', '!=', '')->get(['wonum', 'sc_order', 'odp']);
        foreach ($orders as $o) {
            $query = Order::query()
                ->where(function ($w) { $w->whereNull('odp')->orWhere('odp', ''); })
                ->where('wonum', '!=', $o->wonum);
            if ($o->sc_order) {
                $query->where(function ($w) use ($o) {
                    $w->where('wonum', $o->wonum)->orWhere('sc_order', $o->sc_order);
                });
            } else {
                $query->where('wonum', $o->wonum);
            }
            $terkorelasi += $query->update(['odp' => $o->odp]);
        }
        return back()->with('sukses', "Korelasi selesai: {$terkorelasi} ODP dilengkapi dari pasangan BIMA/KPRO.");
    }

    /**
     * Reset seluruh data order (Data monitoring). Menghapus order_steps & order,
     * sehingga data monitoring ikut kosong.
     */
    public function reset(): RedirectResponse
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');
        DB::transaction(function () {
            \App\Models\OrderStep::query()->delete();
            \App\Models\HdTicket::query()->delete();
            Order::query()->delete();
        });

        Cache::forget('upload.last_detail');

        return redirect()->route('upload.index')
            ->with('sukses', 'Seluruh data monitoring telah direset.');
    }

    /**
     * Cari ODP dari order lain (BIMA/KPRO) yang punya WONUM atau SCORDERNO sama.
     * Pencocokan dilakukan berdasarkan SCORDERNO (lintas sumber) maupun
     * WONUM (baris yang sama).
     */
    protected function cariOdpKorelasi(string $wonum, ?string $scOrder): ?string
    {
        $q = Order::query()->whereNotNull('odp')->where('odp', '!=', '');
        if ($scOrder) {
            $odp = (clone $q)->where('sc_order', $scOrder)->value('odp');
            if ($odp) return $odp;
        }
        return (clone $q)->where('wonum', $wonum)->value('odp');
    }

    /**
     * Lengkapi order lain yang ODP-nya kosong dengan WONUM atau SCORDERNO
     * sama (BIMA ↔ KPRO). Mengembalikan jumlah baris yang diperbarui.
     */
    protected function isiOdpKePasangan(string $wonum, ?string $scOrder, string $odp): int
    {
        $query = Order::query()
            ->where(function ($w) { $w->whereNull('odp')->orWhere('odp', ''); })
            ->where('wonum', '!=', $wonum);
        if ($scOrder) {
            $query->where(function ($w) use ($wonum, $scOrder) {
                $w->where('wonum', $wonum)->orWhere('sc_order', $scOrder);
            });
        } else {
            $query->where('wonum', $wonum);
        }
        return $query->update(['odp' => $odp]);
    }

    /**
     * Baca berkas CSV/TSV/XLSX dan kembalikan [header, rows].
     * @return array{0: array<int,string>, 1: iterable<int,array<int,mixed>>}
     */
    protected function bacaBerkas(string $path, string $ekstensi): array
    {
        if ($ekstensi === 'xlsx') {
            return $this->bacaXlsx($path);
        }
        // Berkas .xls ekspor sistem ODP berupa tabel HTML, bukan Excel biner.
        $isi = file_get_contents($path);
        if ($isi !== false && preg_match('/<table/i', $isi)) {
            return $this->bacaHtmlTabel($isi);
        }
        return $this->bacaCsv($path);
    }

    /**
     * Baca tabel HTML (berkas .xls ekspor ODP) dan kembalikan [header, rows].
     * @return array{0: array<int,string>, 1: array<int,array<int,string>>}
     */
    protected function bacaHtmlTabel(string $isi): array
    {
        $dom = new \DOMDocument();
        $lama = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$isi);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        $header = null;
        $rows = [];
        foreach ($dom->getElementsByTagName('tr') as $tr) {
            $sel = [];
            foreach ($tr->childNodes as $anak) {
                if ($anak instanceof \DOMElement && in_array(strtolower($anak->tagName), ['td', 'th'], true)) {
                    $sel[] = trim(preg_replace('/\s+/u', ' ', $anak->textContent));
                }
            }
            if ($sel === [] || count(array_filter($sel, fn ($v) => $v !== '')) === 0) continue;
            if ($header === null) {
                $header = $sel;
            } else {
                $rows[] = $sel;
            }
        }

        if (! $header) {
            throw new \RuntimeException('Tabel pada berkas tidak ditemukan.');
        }

        return [$header, $rows];
    }

    /**
     * @return array{0: array<int,string>, 1: array<int,array<int,mixed>>}
     */
    protected function bacaCsv(string $path): array
    {
        $isi = file_get_contents($path);
        if ($isi === false || trim($isi) === '') {
            throw new \RuntimeException('Berkas kosong atau tidak terbaca.');
        }
        // Deteksi pemisah: tab (ekspor KPRO) atau koma/titik koma.
        $barisPertama = strtok($isi, "\n");
        $pemisah = str_contains((string) $barisPertama, "\t") ? "\t" : (substr_count((string) $barisPertama, ';') > substr_count((string) $barisPertama, ',') ? ';' : ',');

        $stream = fopen($path, 'r');
        if (! $stream) {
            throw new \RuntimeException('Berkas tidak bisa dibuka.');
        }
        $header = fgetcsv($stream, 0, $pemisah);
        if (! $header) {
            fclose($stream);
            throw new \RuntimeException('Baris header tidak ditemukan.');
        }
        $rows = [];
        while (($row = fgetcsv($stream, 0, $pemisah)) !== false) {
            // Lewati baris kosong.
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) continue;
            $rows[] = $row;
        }
        fclose($stream);
        return [$header, $rows];
    }

    /**
     * Parser XLSX minimal (tanpa dependency) menggunakan ZipArchive.
     * @return array{0: array<int,string>, 1: array<int,array<int,mixed>>}
     */
    protected function bacaXlsx(string $path): array
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('Format XLSX tidak bisa diproses karena ekstensi ZipArchive PHP tidak aktif. Gunakan CSV/TSV.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Berkas XLSX tidak bisa dibuka (mungkin rusak).');
        }

        // Shared strings.
        $shared = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $ss = @simplexml_load_string($ssXml);
            if ($ss) {
                foreach ($ss->si as $si) {
                    // Teks bisa langsung di <t> atau pecah di <r><t>.
                    if (isset($si->t)) {
                        $shared[] = (string) $si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $shared[] = $text;
                    }
                }
            }
        }

        // Ambil sheet pertama.
        $sheetName = 'xl/worksheets/sheet1.xml';
        $sheetXml = $zip->getFromName($sheetName);
        if ($sheetXml === false) {
            // Cari sheet apa pun.
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                    $sheetXml = $zip->getFromName($name);
                    break;
                }
            }
        }
        $zip->close();

        if ($sheetXml === false || $sheetXml === null) {
            throw new \RuntimeException('Sheet pada berkas XLSX tidak ditemukan.');
        }

        $sheet = @simplexml_load_string($sheetXml);
        if (! $sheet || ! isset($sheet->sheetData)) {
            throw new \RuntimeException('Isi sheet XLSX tidak terbaca.');
        }

        $allRows = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r']; // mis. A1, BC2
                $colIndex = $this->kolomIndexXlsx($ref);
                $type = (string) $c['t'];
                $value = '';
                if ($type === 's') {
                    $idx = (int) ((string) $c->v);
                    $value = $shared[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string) $c->is->t;
                } elseif ($type === 'b') {
                    $value = ((string) $c->v) === '1' ? '1' : '0';
                } else {
                    // Angka / tanggal (nilai mentah). Jika ada <v> pakai itu.
                    $value = isset($c->v) ? (string) $c->v : (string) $c->is->t;
                }
                $cells[$colIndex] = $value;
            }
            if (empty($cells)) {
                $allRows[] = [];
                continue;
            }
            $max = max(array_keys($cells));
            $full = [];
            for ($i = 0; $i <= $max; $i++) {
                $full[$i] = $cells[$i] ?? '';
            }
            $allRows[] = $full;
        }

        if (empty($allRows)) {
            throw new \RuntimeException('Berkas XLSX kosong.');
        }

        // Header = baris pertama yang tidak kosong.
        $header = null;
        $dataRows = [];
        foreach ($allRows as $i => $row) {
            $kosong = count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0;
            if ($kosong) continue;
            if ($header === null) {
                $header = array_map(fn ($v) => (string) $v, $row);
            } else {
                $dataRows[] = $row;
            }
        }

        if (! $header) {
            throw new \RuntimeException('Baris header tidak ditemukan pada XLSX.');
        }

        return [$header, $dataRows];
    }

    /**
     * Konversi referensi kolom XLSX (A, B, ..., AA) ke indeks 0-based.
     */
    protected function kolomIndexXlsx(string $cellRef): int
    {
        if (! preg_match('/([A-Z]+)/i', $cellRef, $m)) return 0;
        $letters = strtoupper($m[1]);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $index - 1);
    }
}
