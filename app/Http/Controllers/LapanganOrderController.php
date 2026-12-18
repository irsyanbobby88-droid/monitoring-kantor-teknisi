<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdvanceOrderRequest;
use App\Http\Requests\CancelOrderRequest;
use App\Http\Requests\StoreOrderHdRequest;
use App\Models\HdTicket;
use App\Models\Order;
use App\Models\User;
use App\Support\HdSkema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Alur order di aplikasi lapangan: milik teknisi yang sedang masuk. */
class LapanganOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $teknisi = $request->user()->technician;
        abort_unless($teknisi, 403, 'Akun ini belum tertaut ke profil teknisi.');

        $orders = Order::query()
            ->where('technician_id', $teknisi->id)
            ->with(['sto', 'steps', 'hdTicket.evidences'])
            ->orderByDesc('updated_at')
            ->get();

        return Inertia::render('Lapangan/Order', [
            'teknisi' => [
                'nama' => $teknisi->nama,
                'status' => $teknisi->status,
                'sto' => $teknisi->stos()->pluck('kode'),
            ],
            'orders' => $orders->map(fn (Order $order) => $this->ringkasOrder($order)),
            'skema' => $this->skemaHd(),
        ]);
    }

    /** Memajukan order satu tahap; tahap tujuan sudah divalidasi request. */
    public function advance(AdvanceOrderRequest $request, Order $order): RedirectResponse
    {
        $this->pastikanPemilik($request->user(), $order);
        $step = (string) $request->validated('step');

        // Order tidak boleh ditutup selama tiket HD masih draf atau dipegang HD.
        $tiketGantung = $order->hdTicket;
        if ($step === 'selesai' && $tiketGantung && ! in_array($tiketGantung->status, ['selesai', 'dibatalkan'], true)) {
            return back()->withErrors([
                'step' => $tiketGantung->status === 'draft'
                    ? 'Masih ada draf HD yang belum dikirim. Kirim atau hapus drafnya dulu.'
                    : 'Order masih menunggu HD. Selesaikan setelah HD memberi keterangan.',
            ]);
        }

        DB::transaction(function () use ($order, $step, $request) {
            $waktu = now();

            $order->steps()->firstOrCreate(
                ['step' => $step],
                [
                    'oleh_user_id' => $request->user()->id,
                    'catatan' => $request->input('catatan'),
                    'terjadi_at' => $waktu,
                ],
            );

            $order->tahap = $step;
            if ($step === 'diterima') {
                $order->diterima_at = $waktu;
            }
            if ($step === 'selesai') {
                $order->selesai_at = $waktu;
            }
            $order->save();
        });

        return back()->with('sukses', "Order {$order->wonum} maju ke tahap ".$this->label($step).'.');
    }

    /** Membatalkan order beserta alasannya. */
    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        $this->pastikanPemilik($request->user(), $order);

        if ($order->sudahTuntas()) {
            return back()->withErrors(['alasan' => 'Order ini sudah selesai atau dibatalkan.']);
        }

        DB::transaction(function () use ($order, $request) {
            $order->steps()->firstOrCreate(
                ['step' => 'dibatalkan'],
                [
                    'oleh_user_id' => $request->user()->id,
                    'catatan' => $request->validated('alasan'),
                    'terjadi_at' => now(),
                ],
            );

            $order->update([
                'tahap' => 'dibatalkan',
                'batal_alasan' => $request->validated('alasan'),
            ]);
        });

        return back()->with('sukses', "Order {$order->wonum} dibatalkan.");
    }

    /** Bentuk ringkas order yang dikirim ke halaman Inertia. */
    private function ringkasOrder(Order $order): array
    {
        $tiket = $order->hdTicket;

        return [
            'id' => $order->id,
            'wonum' => $order->wonum,
            'pelanggan' => $order->customer_name,
            'paket' => $order->package_name,
            'odp' => $order->odp,
            'sto' => $order->sto?->kode,
            'sc_order' => $order->sc_order,
            'sc_order_tampil' => $order->scOrderTampil(),
            'tiket_order' => $order->nilaiMentah(['TIKETID', 'TIKET_ID', 'TIKETORDER', 'TIKET_ORDER']),
            'alamat' => $order->nilaiMentah(['ADDRESS', 'CUSTOMERADDRESS', 'ALAMAT']),
            'status_bima' => $order->status_bima,
            'tahap' => $order->tahap,
            'progres' => $order->progresPersen(),
            'batal_alasan' => $order->batal_alasan,
            'steps' => collect(Order::TAHAP)->map(fn (string $tahap) => [
                'tahap' => $tahap,
                'label' => $this->label($tahap),
                'waktu' => $order->steps->firstWhere('step', $tahap)?->terjadi_at?->format('d/m/Y H:i'),
            ])->values(),
            'tiket' => $tiket ? $this->ringkasTiket($tiket, $order) : null,
        ];
    }

    private function ringkasTiket(HdTicket $tiket, Order $order): array
    {
        $tiket->loadMissing('evidences');

        $evidences = $tiket->evidences->keyBy('jenis');

        return [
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
            'dikirim_at' => $tiket->dikirim_at?->format('d/m/Y H:i'),
            'diambil_at' => $tiket->diambil_at?->format('d/m/Y H:i'),
            'dialihkan_daman_at' => $tiket->dialihkan_daman_at?->format('d/m/Y H:i'),
            'daman_selesai_at' => $tiket->daman_selesai_at?->format('d/m/Y H:i'),
            'selesai_at' => $tiket->selesai_at?->format('d/m/Y H:i'),
            'boleh_dikirim' => $tiket->bolehDikirim(),
            'bukti_kurang' => $tiket->buktiKurang(),
            'bukti' => collect(HdSkema::bukti($tiket->hd))->map(function (array $item) use ($evidences) {
                $baris = $evidences->get($item['id']);

                return [
                    'jenis' => $item['id'],
                    'judul' => $item['judul'],
                    'sifat' => $item['jenis'],
                    'ada' => (bool) $baris?->lengkap(),
                    'url' => $baris?->foto_path ? route('bukti.show', $baris) : null,
                    'lat' => $baris?->lat,
                    'lng' => $baris?->lng,
                    'akurasi' => $baris?->akurasi,
                    'sumber_gps' => $baris?->sumber_gps,
                    'waktu' => $baris?->diambil_at?->format('d/m/Y H:i'),
                ];
            })->values(),
            'data' => collect(StoreOrderHdRequest::JENIS)
                ->contains($tiket->hd)
                ? collect(HdSkema::fieldHd($tiket->hd))
                    ->mapWithKeys(fn (string $kunci) => [$kunci => $tiket->data[$kunci] ?? ''])
                    ->filter()
                : [],
            'order_wonum' => $order->wonum,
        ];
    }

    private function skemaHd(): array
    {
        $labelKhusus = ['an' => 'A/N', 't7' => 'T7', 'idValins' => 'ID VALINS', 'snOntLama' => 'SN ONT LAMA', 'snOntBaru' => 'SN ONT BARU', 'ipCam' => 'IP CAM', 'wifiExt' => 'WIFI EXT', 'scOrder' => 'SC ORDER', 'odpBaru' => 'ODP BARU', 'odpLama' => 'ODP LAMA', 'portBaru' => 'PORT BARU', 'alasanRevoke' => 'ALASAN REVOKE', 'noLayanan' => 'NO LAYANAN'];

        return collect(StoreOrderHdRequest::JENIS)->mapWithKeys(function (string $hd) use ($labelKhusus) {
            $wajib = HdSkema::fieldWajib($hd);

            return [$hd => [
                'jenis' => $hd,
                'wajib' => $wajib,
                // SC ORDER tampil terisi otomatis dari detail order dan dikunci.
                'fields' => collect(HdSkema::fieldHd($hd))
                    ->map(fn (string $kunci) => [
                        'key' => $kunci,
                        'label' => $labelKhusus[$kunci] ?? strtoupper(Str::headline($kunci)),
                        'wajib' => in_array($kunci, $wajib, true),
                        'multiline' => in_array($kunci, HdSkema::multiline(), true),
                        'terkunci' => $kunci === 'scOrder',
                    ])->values(),
                'bukti' => HdSkema::bukti($hd),
            ]];
        })->all();
    }

    private function label(string $tahap): string
    {
        return [
            'terkirim' => 'Terkirim',
            'diterima' => 'Diterima',
            'berangkat' => 'Menuju lokasi',
            'pengerjaan' => 'Pengerjaan',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ][$tahap] ?? $tahap;
    }

    /** Hanya teknisi pemilik order (atau admin) yang boleh mengubah order. */
    private function pastikanPemilik(User $user, Order $order): void
    {
        $teknisi = $user->technician;
        abort_unless(
            $user->isAdmin() || ($teknisi && $order->technician_id === $teknisi->id),
            403,
            'Order ini bukan milik Anda.',
        );
    }
}
