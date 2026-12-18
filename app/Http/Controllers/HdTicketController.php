<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateHdTicketStatusRequest;
use App\Models\HdTicket;
use App\Notifications\TiketHdDiperbarui;
use App\Support\HdSkema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Antrean tiket HD; akun HD PSB/DAMAN dibatasi ke antreannya masing-masing. */
class HdTicketController extends Controller
{
    /**
     * Pemetaan menu per-jenis ke nilai kolom `hd`.
     * Menu PSB mencakup ASSURANCE (tim yang sama); DAMAN khusus DAMAN.
     *
     * @var array<string, list<string>>
     */
    public const JENIS_MENU = [
        'psb' => ['PSB', 'ASSURANCE'],
        'logic' => ['LOGIC'],
        'daman' => ['DAMAN'],
    ];

    /** Jenis menu yang boleh dibuka peran HD khusus. */
    public function jenisUntukPeran(string $peran): ?array
    {
        return match ($peran) {
            'hd_psb' => ['psb', 'logic'],
            'hd_daman' => ['daman'],
            default => null,
        };
    }

    public function index(Request $request, ?string $jenis = null): Response
    {
        if ($jenis !== null && ! array_key_exists($jenis, self::JENIS_MENU)) {
            abort(404);
        }

        $peran = $request->user()->peran;
        $bolehJenis = $this->jenisUntukPeran($peran);
        if ($jenis !== null && $bolehJenis !== null && ! in_array($jenis, $bolehJenis, true)) {
            abort(403, 'Peran akun ini tidak boleh membuka antrean tersebut.');
        }

        $terbatas = $bolehJenis !== null;
        $filter = (string) $request->query('status', 'aktif');
        $status = match ($filter) {
            'draft', 'draf' => ['draft'],
            'terkirim' => ['terkirim'],
            'diproses' => ['diproses'],
            'menunggu_daman' => ['menunggu_daman'],
            'diproses_daman' => ['diproses_daman'],
            'kembali_psb' => ['kembali_psb'],
            'daman' => ['menunggu_daman', 'diproses_daman'],
            'selesai' => ['selesai'],
            'dibatalkan' => ['dibatalkan'],
            'semua' => ['draft', ...HdTicket::AKTIF, 'selesai', 'dibatalkan'],
            default => HdTicket::AKTIF,
        };

        // Saringan tim: akun HD PSB/DAMAN selalu terkunci ke antreannya
        // sendiri; admin/operator boleh melihat semua atau memilih antrean.
        // Bila dibuka lewat menu per-jenis, saringan tim mengikuti menu itu.
        $tim = match (true) {
            $jenis === 'daman' => 'daman',
            $jenis !== null => 'psb',
            $peran === 'hd_psb' => 'psb',
            $peran === 'hd_daman' => 'daman',
            default => (string) $request->query('tim', 'semua'),
        };
        if (! in_array($tim, ['semua', 'psb', 'daman'], true)) {
            $tim = 'semua';
        }

        $query = HdTicket::query()
            ->whereIn('status', $status)
            ->with(['order.sto', 'technician', 'evidences']);

        if ($tim === 'psb') {
            $query->where('hd', '!=', 'DAMAN')
                ->whereNotIn('status', ['menunggu_daman', 'diproses_daman']);
        } elseif ($tim === 'daman') {
            $query->where(function ($q) {
                $q->whereIn('status', ['menunggu_daman', 'diproses_daman'])
                    ->orWhere('hd', 'DAMAN')
                    ->orWhere(fn ($q2) => $q2->whereNotNull('daman_oleh_user_id')
                        ->whereIn('status', ['selesai', 'dibatalkan']));
            });
        }

        // Menu per-jenis menyaring kolom hd persis untuk PSB/Logic. Menu
        // DAMAN tidak: antrean DAMAN juga memuat tiket PSB yang dialihkan
        // (status menunggu_daman/diproses_daman), jadi penyaring tim di
        // atas sudah cukup dan tiket alihan tidak boleh hilang.
        if ($jenis !== null && $jenis !== 'daman') {
            $query->whereIn('hd', self::JENIS_MENU[$jenis]);
        }

        $cari = [
            'sc' => trim((string) $request->query('cari_sc', '')),
            'tiket' => trim((string) $request->query('cari_tiket', '')),
            'odp' => trim((string) $request->query('cari_odp', '')),
            'teknisi' => trim((string) $request->query('cari_teknisi', '')),
        ];
        if ($cari['sc'] !== '') {
            $query->where(fn ($q) => $q
                ->where('sc_order', 'like', "%{$cari['sc']}%")
                ->orWhereHas('order', fn ($o) => $o->where('sc_order', 'like', "%{$cari['sc']}%")));
        }
        if ($cari['tiket'] !== '') {
            $query->where('nomor', 'like', "%{$cari['tiket']}%");
        }
        if ($cari['odp'] !== '') {
            $query->whereHas('order', fn ($o) => $o->where('odp', 'like', "%{$cari['odp']}%"));
        }
        if ($cari['teknisi'] !== '') {
            $query->whereHas('technician', fn ($t) => $t->where('nama', 'like', "%{$cari['teknisi']}%"));
        }

        $tickets = $query
            ->orderByRaw("CASE status WHEN 'terkirim' THEN 0 WHEN 'diproses' THEN 1 WHEN 'menunggu_daman' THEN 2 WHEN 'diproses_daman' THEN 3 WHEN 'kembali_psb' THEN 4 WHEN 'draft' THEN 5 WHEN 'selesai' THEN 6 ELSE 7 END")
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('Hd/Index', [
            'filter' => $filter,
            'tim' => $tim,
            'cari' => $cari,
            'jenis' => $jenis,
            'peran' => $peran,
            'terbatas' => $terbatas,
            'tickets' => $tickets->map(fn (HdTicket $tiket) => [
                'id' => $tiket->id,
                'nomor' => $tiket->nomor,
                'jenis' => $tiket->hd,
                'status' => $tiket->status,
                'status_label' => $tiket->labelStatus(),
                'status_hd' => $tiket->status_hd,
                'catatan_hd' => $tiket->catatan_hd,
                'catatan_psb' => $tiket->catatan_psb,
                'catatan_daman' => $tiket->catatan_daman,
                'batal_alasan' => $tiket->batal_alasan,
                'dibuat' => $tiket->created_at?->format('d/m/Y H:i'),
                'dikirim' => $tiket->dikirim_at?->format('d/m/Y H:i'),
                'diambil' => $tiket->diambil_at?->format('d/m/Y H:i'),
                'dialihkan_daman' => $tiket->dialihkan_daman_at?->format('d/m/Y H:i'),
                'daman_diambil' => $tiket->daman_diambil_at?->format('d/m/Y H:i'),
                'daman_selesai' => $tiket->daman_selesai_at?->format('d/m/Y H:i'),
                'selesai' => $tiket->selesai_at?->format('d/m/Y H:i'),
                'technician' => $tiket->technician?->nama,
                'order' => [
                    'wonum' => $tiket->order?->wonum,
                    'sc_order' => $tiket->sc_order ?? $tiket->order?->sc_order,
                    'pelanggan' => $tiket->order?->customer_name,
                    'odp' => $tiket->order?->odp,
                    'sto' => $tiket->order?->sto?->kode,
                ],
                'data' => collect($tiket->data)
                    ->except(['scOrder'])
                    ->filter(fn ($nilai) => trim((string) $nilai) !== '')
                    ->all(),
                'bukti' => $tiket->evidences->map(fn ($baris) => [
                    'jenis' => $baris->jenis,
                    'judul' => collect(HdSkema::bukti($tiket->hd))->firstWhere('id', $baris->jenis)['judul'] ?? $baris->jenis,
                    'url' => $baris->foto_path ? route('bukti.show', $baris) : null,
                    'lat' => $baris->lat,
                    'lng' => $baris->lng,
                    'akurasi' => $baris->akurasi,
                    'sumber_gps' => $baris->sumber_gps,
                    'waktu' => $baris->diambil_at?->format('d/m/Y H:i'),
                ])->values(),
            ]),
        ]);
    }


    /** Halaman pengerjaan satu tiket (dibuka lewat tombol Pickup di antrean). */
    public function show(Request $request, HdTicket $hd_ticket): Response
    {
        $peran = $request->user()->peran;
        $statusDaman = ['menunggu_daman', 'diproses_daman'];
        $milikDaman = $hd_ticket->hd === 'DAMAN'
            || in_array($hd_ticket->status, $statusDaman, true)
            || ($hd_ticket->daman_oleh_user_id !== null && in_array($hd_ticket->status, ['selesai', 'dibatalkan'], true));

        if ($peran === 'hd_daman' && ! $milikDaman) {
            abort(403, 'Peran akun ini tidak boleh membuka tiket tersebut.');
        }
        if ($peran === 'hd_psb' && ($hd_ticket->hd === 'DAMAN' || in_array($hd_ticket->status, $statusDaman, true))) {
            abort(403, 'Peran akun ini tidak boleh membuka tiket tersebut.');
        }

        $hd_ticket->load(['order.sto', 'technician', 'evidences']);

        $order = $hd_ticket->order;
        $odpModel = null;
        $stoKode = $order?->sto?->kode;
        if ($order?->odp) {
            $needle = trim((string) $order->odp);
            // Order menyimpan ODP dalam format campuran, mis.
            // "ODP-TEG-FBT/015 FBT/D02/015.01": bagian sebelum spasi adalah
            // nama master ODP, bagian setelah spasi adalah kode master ODP.
            // Kumpulkan kandidat yang mungkin cocok dengan master ODP.
            $kandidat = [$needle];
            foreach (preg_split('/\s+/', $needle) as $bagian) {
                $bagian = trim($bagian);
                if ($bagian !== '' && $bagian !== $needle) {
                    $kandidat[] = $bagian;
                }
            }
            // Pencocokan dibatasi ke STO order dulu agar kode ODP yang sama
            // di STO berbeda tidak salah cocok (penyebab lokasi ODP silang-STO).
            $cari = function (string $kolom, string $cand, bool $persis, bool $batasiSto) use ($stoKode) {
                $q = \App\Models\Odp::query();
                if ($persis) {
                    $q->whereRaw('UPPER('.$kolom.') = ?', [mb_strtoupper($cand)]);
                } else {
                    $q->where($kolom, 'like', '%'.$cand.'%');
                }
                if ($batasiSto && $stoKode) {
                    $q->where('sto', $stoKode);
                }
                return $q->first();
            };

            // Pencocokan persis: kode lalu nama. Utamakan STO yang sama dengan
            // order (mencegah lokasi ODP silang-STO); fallback tanpa filter STO
            // hanya untuk record yang sto-nya kosong.
            $terima = function (?\App\Models\Odp $d) use ($stoKode): bool {
                if (! $d) return false;
                if (! $stoKode || ! $d->sto) return true;
                return strcasecmp((string) $d->sto, (string) $stoKode) === 0;
            };
            $coba = function (string $kol, string $cand, bool $persis, bool $batasiSto) use ($cari, $stoKode) {
                return $cari($kol, $cand, $persis, $batasiSto && $stoKode);
            };
            foreach ([true, false] as $batasiSto) {
                foreach ($kandidat as $cand) {
                    $k = $coba('kode', $cand, true, $batasiSto);
                    if ($terima($k)) { $odpModel = $k; break 2; }
                }
                foreach ($kandidat as $cand) {
                    $k = $coba('nama', $cand, true, $batasiSto);
                    if ($terima($k)) { $odpModel = $k; break 2; }
                }
                foreach ($kandidat as $cand) {
                    if (mb_strlen($cand) < 4) continue;
                    $k = $coba('kode', $cand, false, $batasiSto);
                    if ($terima($k)) { $odpModel = $k; break 2; }
                }
                foreach ($kandidat as $cand) {
                    if (mb_strlen($cand) < 4) continue;
                    $k = $coba('nama', $cand, false, $batasiSto);
                    if ($terima($k)) { $odpModel = $k; break 2; }
                }
                if (! $stoKode) break;
            }
        }
        // Lokasi ODP diambil dari master ODP yang sudah diunggah (prioritas),
        // lalu fallback ke koordinat ODP yang tersimpan di order. Jika kolom
        // lat/lng master kosong, coba baca dari data mentahnya.
        $latOdp = $odpModel?->lat;
        $lngOdp = $odpModel?->lng;
        if (($latOdp === null || $lngOdp === null) && $odpModel?->data) {
            foreach (['LATITUDE', 'LAT', 'LATITUDEODP', 'LATODP', 'LATITUDEIND', 'LATITUDEINS'] as $k) {
                if (isset($odpModel->data[$k]) && is_numeric(str_replace(',', '.', (string) $odpModel->data[$k]))) {
                    $latOdp = str_replace(',', '.', (string) $odpModel->data[$k]);
                    break;
                }
            }
            foreach (['LONGITUDE', 'LNG', 'LONG', 'LONGITUDEODP', 'LONGODP', 'LONGITUDEIND', 'LONGITUDEINS'] as $k) {
                if (isset($odpModel->data[$k]) && is_numeric(str_replace(',', '.', (string) $odpModel->data[$k]))) {
                    $lngOdp = str_replace(',', '.', (string) $odpModel->data[$k]);
                    break;
                }
            }
        }
        $latOdp = $latOdp ?? $order?->lat_odp;
        $lngOdp = $lngOdp ?? $order?->lng_odp;
        $lokasiOnt = $hd_ticket->evidences->firstWhere('jenis', 'lokasi-ont');
        $latRumah = $hd_ticket->data['lat_rumah'] ?? $lokasiOnt?->lat;
        $lngRumah = $hd_ticket->data['lng_rumah'] ?? $lokasiOnt?->lng;
        $jarak = null;
        $jarakSumber = null;
        if ($latOdp !== null && $lngOdp !== null && $latRumah !== null && $lngRumah !== null) {
            // Jarak dihitung langsung (haversine) agar halaman tidak menunggu
            // layanan rute eksternal yang lambat/tidak stabil. Tautan Google
            // Maps tetap tersedia untuk rute jalan yang akurat.
            $jarak = $this->jarakMeter((float) $latOdp, (float) $lngOdp, (float) $latRumah, (float) $lngRumah);
            $jarakSumber = 'lurus';
        }
        $snOnt = $hd_ticket->data['snOnt'] ?? $hd_ticket->data['snOntBaru'] ?? $hd_ticket->data['snOntLama'] ?? null;
        $alamat = $hd_ticket->data['alamat'] ?? $order?->nilaiMentah(['ADDRESS', 'ALAMAT', 'CUSTOMERADDRESS', 'ALAMATPELANGGAN']);

        $ringkasan = [
            'nomor_tiket' => $hd_ticket->nomor,
            'sc_order' => $hd_ticket->sc_order ?: $order?->scOrderTampil(),
            'sn_ont' => $snOnt,
            'no_layanan' => $order?->service_num ?: ($hd_ticket->data['no_layanan'] ?? $hd_ticket->data['noLayanan'] ?? null),
            'odp' => $order?->odp,
            'lat_odp' => $latOdp,
            'lng_odp' => $lngOdp,
            'lat_rumah' => $latRumah,
            'lng_rumah' => $lngRumah,
            'jarak' => $jarak,
            'jarak_sumber' => $jarakSumber,
            'alamat' => $alamat,
            'link_rute' => ($latOdp !== null && $lngOdp !== null && $latRumah !== null && $lngRumah !== null)
                ? sprintf('https://www.google.com/maps/dir/%s,%s/%s,%s', $latOdp, $lngOdp, $latRumah, $lngRumah)
                : null,
        ];

        $kembali = match (true) {
            $peran === 'hd_daman' => route('hd.jenis', 'daman'),
            $peran === 'hd_psb' => route('hd.jenis', 'psb'),
            $milikDaman => route('hd.jenis', 'daman'),
            default => route('hd.index'),
        };

        return Inertia::render('Hd/Show', [
            'fieldHd' => HdSkema::fieldHd($hd_ticket->hd),
            'fieldMultiline' => HdSkema::multiline(),
            'kembali' => $kembali,
            'tiket' => [
                'id' => $hd_ticket->id,
                'nomor' => $hd_ticket->nomor,
                'jenis' => $hd_ticket->hd,
                'status' => $hd_ticket->status,
                'status_label' => $hd_ticket->labelStatus(),
                'status_hd' => $hd_ticket->status_hd,
                'catatan_hd' => $hd_ticket->catatan_hd,
                'catatan_psb' => $hd_ticket->catatan_psb,
                'catatan_daman' => $hd_ticket->catatan_daman,
                'batal_alasan' => $hd_ticket->batal_alasan,
                'dibuat' => $hd_ticket->created_at?->format('d/m/Y H:i'),
                'dikirim' => $hd_ticket->dikirim_at?->format('d/m/Y H:i'),
                'diambil' => $hd_ticket->diambil_at?->format('d/m/Y H:i'),
                'dialihkan_daman' => $hd_ticket->dialihkan_daman_at?->format('d/m/Y H:i'),
                'daman_diambil' => $hd_ticket->daman_diambil_at?->format('d/m/Y H:i'),
                'daman_selesai' => $hd_ticket->daman_selesai_at?->format('d/m/Y H:i'),
                'selesai' => $hd_ticket->selesai_at?->format('d/m/Y H:i'),
                'technician' => $hd_ticket->technician?->nama,
                'order' => [
                    'wonum' => $hd_ticket->order?->wonum,
                    'pelanggan' => $hd_ticket->order?->customer_name,
                    'odp' => $hd_ticket->order?->odp,
                    'sto' => $hd_ticket->order?->sto?->kode,
                ],
                'data' => collect($hd_ticket->data)
                    ->except(['scOrder'])
                    ->filter(fn ($nilai) => trim((string) $nilai) !== '')
                    ->all(),
                'ringkasan' => $ringkasan,
                'bukti' => $hd_ticket->evidences->map(fn ($baris) => [
                    'jenis' => $baris->jenis,
                    'judul' => collect(HdSkema::bukti($hd_ticket->hd))->firstWhere('id', $baris->jenis)['judul'] ?? $baris->jenis,
                    'url' => $baris->foto_path ? route('bukti.show', $baris) : null,
                    'lat' => $baris->lat,
                    'lng' => $baris->lng,
                    'akurasi' => $baris->akurasi,
                    'sumber_gps' => $baris->sumber_gps,
                    'waktu' => $baris->diambil_at?->format('d/m/Y H:i'),
                ])->values(),
            ],
        ]);
    }

    public function updateStatus(UpdateHdTicketStatusRequest $request, HdTicket $hd_ticket): RedirectResponse
    {
        if ($request->filled('status_hd') && ! $request->filled('aksi')) {
            return $this->updateStatusHd($request, $hd_ticket);
        }

        $aksi = (string) $request->validated('aksi');
        $catatan = $request->validated('catatan');

        DB::transaction(function () use ($hd_ticket, $aksi, $catatan, $request) {
            $waktu = now();

            match ($aksi) {
                'ambil' => $hd_ticket->update([
                    'status' => 'diproses',
                    'diambil_at' => $waktu,
                    'diambil_oleh_user_id' => $request->user()->id,
                ]),
                'minta_daman' => $hd_ticket->update([
                    'status' => 'menunggu_daman',
                    'catatan_psb' => $catatan,
                    'dialihkan_daman_at' => $waktu,
                ]),
                'ambil_daman' => $hd_ticket->update([
                    'status' => 'diproses_daman',
                    'daman_diambil_at' => $waktu,
                    'daman_oleh_user_id' => $request->user()->id,
                ]),
                'selesai_daman' => $hd_ticket->update([
                    'status' => 'kembali_psb',
                    'catatan_daman' => $catatan,
                    'daman_selesai_at' => $waktu,
                ]),
                'selesai' => $hd_ticket->update([
                    'status' => 'selesai',
                    'selesai_at' => $waktu,
                    'selesai_oleh_user_id' => $request->user()->id,
                    'catatan_hd' => $catatan,
                ]),
                'batal' => $hd_ticket->update([
                    'status' => 'dibatalkan',
                    'batal_at' => $waktu,
                    'catatan_hd' => $catatan,
                    'batal_alasan' => $catatan,
                ]),
            };
        });

        // Kabari teknisi pemilik tiket hanya saat tiket diambil, selesai
        // (konfirmasi PSB), atau dibatalkan. Serah terima ke DAMAN tetap di
        // internal tim HD sampai PSB mengonfirmasi ke teknisi.
        if (in_array($aksi, ['ambil', 'selesai', 'batal'], true)) {
            $pemilik = $hd_ticket->technician?->user;
            if ($pemilik && $pemilik->id !== $request->user()->id) {
                $pemilik->notify(new TiketHdDiperbarui(
                    $hd_ticket->fresh(['order']),
                    $aksi,
                ));
            }
        }

        $pesan = match ($aksi) {
            'ambil' => "Tiket {$hd_ticket->nomor} diambil dan sedang diproses.",
            'minta_daman' => "Tiket {$hd_ticket->nomor} dialihkan ke HD DAMAN untuk pelurusan.",
            'ambil_daman' => "Tiket {$hd_ticket->nomor} diambil tim DAMAN.",
            'selesai_daman' => "Tiket {$hd_ticket->nomor} selesai di DAMAN dan dikembalikan ke HD PSB.",
            'selesai' => "Tiket {$hd_ticket->nomor} selesai. Keterangan bisa dibaca teknisi.",
            default => "Tiket {$hd_ticket->nomor} dibatalkan.",
        };

        return back()->with('sukses', $pesan);
    }

    /** Memperbarui status HD (dropdown PROGRES/FALLOUT/CLOSED/PS/BATAL ACT/COMPLETED). */
    /** Memperbarui isian data tiket HD (sc_order + data) oleh tim HD/admin. */
    public function updateData(Request $request, HdTicket $hd_ticket): RedirectResponse
    {
        $aturanData = HdSkema::aturanData($hd_ticket->hd);
        unset($aturanData['data.scOrder']);

        $validated = $request->validate([
            'sc_order' => ['nullable', 'string', 'max:100'],
            'data' => ['required', 'array'],
            ...$aturanData,
            'wonum' => ['nullable', 'string', 'max:40'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'odp' => ['nullable', 'string', 'max:100'],
            'sto' => ['nullable', 'string', 'max:20'],
            'teknisi' => ['nullable', 'string', 'max:150'],
            'service_num' => ['nullable', 'string', 'max:40'],
            'lat_odp' => ['nullable', 'numeric'],
            'lng_odp' => ['nullable', 'numeric'],
            'lat_rumah' => ['nullable', 'numeric'],
            'lng_rumah' => ['nullable', 'numeric'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'sn_ont' => ['nullable', 'string', 'max:100'],
            'no_layanan' => ['nullable', 'string', 'max:40'],
        ], [
            'data.*.required' => 'Isian wajib HD belum lengkap.',
        ]);

        // Gabungkan isian yang dikirim ke data yang sudah ada, supaya field
        // yang tidak ditampilkan di formulir (mis. field HD lain) tidak hilang
        // saat HD mengedit data tiket.
        $dataBaru = array_merge($hd_ticket->data ?? [], $validated['data'] ?? []);
        // Simpan override lokasi rumah/alamat/SN/layanan yang diedit manual ke data tiket.
        foreach (['lat_rumah', 'lng_rumah', 'alamat', 'sn_ont', 'no_layanan'] as $k) {
            if (array_key_exists($k, $validated) && $validated[$k] !== null && trim((string) $validated[$k]) !== '') {
                $dataBaru[$k] = $validated[$k];
            }
        }
        // Hapus nilai kosong agar tidak menumpuk kunci kosong.
        $dataBaru = array_filter($dataBaru, fn ($v) => trim((string) $v) !== '');

        DB::transaction(function () use ($hd_ticket, $validated, $dataBaru) {
            $order = $hd_ticket->order;
            if ($order) {
                $ubahOrder = [];
                if (array_key_exists('wonum', $validated) && $validated['wonum'] !== null) {
                    $ubahOrder['wonum'] = $validated['wonum'];
                }
                if (array_key_exists('customer_name', $validated) && $validated['customer_name'] !== null) {
                    $ubahOrder['customer_name'] = $validated['customer_name'];
                }
                if (array_key_exists('odp', $validated) && $validated['odp'] !== null) {
                    $ubahOrder['odp'] = $validated['odp'];
                }
                if (array_key_exists('sto', $validated) && $validated['sto'] !== null && trim((string) $validated['sto']) !== '') {
                    $sto = \App\Models\Sto::whereRaw('UPPER(kode) = ?', [mb_strtoupper(trim((string) $validated['sto']))])->first();
                    if ($sto) {
                        $ubahOrder['sto_id'] = $sto->id;
                    }
                }
                if (array_key_exists('teknisi', $validated) && $validated['teknisi'] !== null && trim((string) $validated['teknisi']) !== '') {
                    $tek = \App\Models\Technician::where('nama', trim((string) $validated['teknisi']))->first();
                    if ($tek) {
                        $ubahOrder['technician_id'] = $tek->id;
                        $hd_ticket->technician_id = $tek->id;
                    }
                }
                if (array_key_exists('sc_order', $validated) && $validated['sc_order'] !== null) {
                    $ubahOrder['sc_order'] = $validated['sc_order'];
                }
                if (array_key_exists('service_num', $validated) && $validated['service_num'] !== null) {
                    $ubahOrder['service_num'] = $validated['service_num'];
                } elseif (array_key_exists('no_layanan', $validated) && $validated['no_layanan'] !== null) {
                    $ubahOrder['service_num'] = $validated['no_layanan'];
                }
                if (array_key_exists('lat_odp', $validated) && $validated['lat_odp'] !== null) {
                    $ubahOrder['lat_odp'] = $validated['lat_odp'];
                }
                if (array_key_exists('lng_odp', $validated) && $validated['lng_odp'] !== null) {
                    $ubahOrder['lng_odp'] = $validated['lng_odp'];
                }
                if (! empty($ubahOrder)) {
                    $order->update($ubahOrder);
                }
            }

            $hd_ticket->update([
                'sc_order' => $validated['sc_order'] ?? $hd_ticket->sc_order,
                'data' => $dataBaru,
                'technician_id' => $hd_ticket->technician_id,
            ]);
        });

        return back()->with('sukses', "Data tiket {$hd_ticket->nomor} diperbarui.");
    }

    public function updateStatusHd(Request $request, HdTicket $hd_ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status_hd' => ['required', 'string', 'in:PROGRES,FALLOUT,CLOSED,PS,BATAL ACT,COMPLETED'],
        ]);

        $statusHd = (string) $validated['status_hd'];
        $user = $request->user();

        DB::transaction(function () use ($hd_ticket, $statusHd, $user) {
            $data = ['status_hd' => $statusHd];

            if ($statusHd === 'PROGRES') {
                $data['diambil_at'] = $hd_ticket->diambil_at ?? now();
                $data['diambil_oleh_user_id'] = $user->id;
                $data['catatan_hd'] = 'Sedang dikerjakan oleh '.$user->name.'.';
            }

            $hd_ticket->update($data);
        });

        if ($statusHd === 'PROGRES') {
            $pemilik = $hd_ticket->technician?->user;
            if ($pemilik && $pemilik->id !== $user->id) {
                $pemilik->notify(new TiketHdDiperbarui(
                    $hd_ticket->fresh(['order']),
                    'ambil',
                ));
            }
        }

        $pesan = $statusHd === 'PROGRES'
            ? "Status tiket {$hd_ticket->nomor} diubah ke PROGRES dan sedang dikerjakan."
            : "Status tiket {$hd_ticket->nomor} diubah ke {$statusHd}.";

        return back()->with('sukses', $pesan);
    }

    /** Jarak haversine dalam meter antara dua titik koordinat. */
    private function jarakMeter(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return (int) round($r * $c);
    }
}
