<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStep;
use App\Models\Sto;
use App\Models\Technician;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Daftar order Data monitoring (dipindah dari prototipe Fieldstats ke DB). */
class MonitoringController extends Controller
{
    public function index(Request $request): Response
    {
        $cari = trim((string) $request->query('q', ''));
        $sto = (string) $request->query('sto', '');
        $tahap = (string) $request->query('tahap', '');
        $odp = (string) $request->query('odp', '');
        $perHalaman = 25;

        $query = Order::query()
            ->with(['sto', 'technician'])
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($w) use ($cari) {
                    $w->where('wonum', 'like', "%{$cari}%")
                        ->orWhere('customer_name', 'like', "%{$cari}%")
                        ->orWhere('sc_order', 'like', "%{$cari}%")
                        ->orWhere('service_num', 'like', "%{$cari}%")
                        ->orWhere('odp', 'like', "%{$cari}%");
                });
            })
            ->when($sto !== '', fn ($q) => $q->whereHas('sto', fn ($s) => $s->where('kode', $sto)))
            ->when($tahap !== '', fn ($q) => $q->where('tahap', $tahap))
            ->when($odp === 'kosong', fn ($q) => $q->where(function ($w) {
                $w->whereNull('odp')->orWhere('odp', '');
            }))
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        $orders = $query->paginate($perHalaman)->withQueryString();

        $agg = Order::query()
            ->selectRaw("COUNT(*) as total")
            ->selectRaw("SUM(CASE WHEN tahap NOT IN ('selesai','dibatalkan') THEN 1 ELSE 0 END) as aktif")
            ->selectRaw("SUM(CASE WHEN tahap = 'selesai' THEN 1 ELSE 0 END) as selesai")
            ->selectRaw("SUM(CASE WHEN tahap = 'dibatalkan' THEN 1 ELSE 0 END) as dibatalkan")
            ->selectRaw("SUM(CASE WHEN odp IS NULL OR odp = '' THEN 1 ELSE 0 END) as odp_kosong")
            ->first();

        $ringkasan = [
            'total' => (int) ($agg->total ?? 0),
            'aktif' => (int) ($agg->aktif ?? 0),
            'selesai' => (int) ($agg->selesai ?? 0),
            'dibatalkan' => (int) ($agg->dibatalkan ?? 0),
            'odp_kosong' => (int) ($agg->odp_kosong ?? 0),
        ];

        return Inertia::render('Monitoring/Index', [
            'orders' => $orders->through(fn (Order $o) => [
                'id' => $o->id,
                'wonum' => $o->wonum,
                'pelanggan' => $o->customer_name,
                'sto' => $o->sto?->kode,
                'paket' => $o->package_name,
                'sc_order' => $o->sc_order,
                'service_num' => $o->service_num,
                'odp' => $o->odp,
                'teknisi' => $o->technician?->nama,
                'technician_id' => $o->technician_id,
                'sto_id' => $o->sto_id,
                'tahap' => $o->tahap,
                'status_bima' => $o->status_bima,
                'hd' => $o->hd,
                'tanggal' => $o->tanggal?->format('Y-m-d'),
                'status_date' => $o->status_date?->format('Y-m-d'),
                'data_bima' => $o->data_bima,
                'data_kpro' => $o->data_kpro,
            ]),
            'filter' => ['q' => $cari, 'sto' => $sto, 'tahap' => $tahap, 'odp' => $odp],
            'stos' => Sto::orderBy('kode')->get(['id', 'kode', 'nama']),
            'teknisiOpsi' => Technician::with('stos:id,kode')
                ->withCount(['orders as beban' => fn ($q) => $q->whereNotIn('tahap', ['selesai', 'dibatalkan'])])
                ->orderBy('nama')
                ->get()
                ->map(fn (Technician $t) => [
                    'id' => $t->id,
                    'nama' => $t->nama,
                    'kode' => $t->kode,
                    'status' => $t->status,
                    'beban' => $t->beban,
                    'workzone' => $t->workzone,
                    'sto_ids' => $t->stos->pluck('id')->values(),
                ]),
            'ringkasan' => $ringkasan,
            'tahapOpsi' => Order::TAHAP,
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        // Field opsional yang dikirim kosong dari form (string '') harus
        // diperlakukan sebagai null agar lolos validasi nullable/integer/date.
        $request->merge([
            'sto_id' => $request->input('sto_id') === '' ? null : $request->input('sto_id'),
            'technician_id' => $request->input('technician_id') === '' ? null : $request->input('technician_id'),
            'tanggal' => $request->input('tanggal') === '' ? null : $request->input('tanggal'),
            'status_date' => $request->input('status_date') === '' ? null : $request->input('status_date'),
        ]);

        $data = $request->validate([
            'wonum' => ['required', 'string', 'max:40', Rule::unique('orders', 'wonum')->ignore($order->id)],
            'customer_name' => ['required', 'string', 'max:150'],
            'sc_order' => ['nullable', 'string', 'max:60'],
            'odp' => ['nullable', 'string', 'max:100'],
            'package_name' => ['nullable', 'string', 'max:80'],
            'service_num' => ['nullable', 'string', 'max:40'],
            'status_bima' => ['nullable', 'string', 'max:30'],
            'tahap' => ['required', Rule::in([...Order::TAHAP, Order::DIBATALKAN])],
            'sto_id' => ['nullable', 'integer', 'exists:stos,id'],
            'technician_id' => ['nullable', 'integer', 'exists:technicians,id'],
            'tanggal' => ['nullable', 'date'],
            'status_date' => ['nullable', 'date'],
        ]);

        $order->update($data);

        return back()->with('sukses', "Order {$order->wonum} diperbarui.");
    }

    public function destroy(Order $order): RedirectResponse
    {
        $wonum = $order->wonum;
        $order->delete();

        return back()->with('sukses', "Order {$wonum} dihapus.");
    }

    public function send(Request $request, Order $order): RedirectResponse
    {
        if ($order->sudahTuntas()) {
            return back()->with('galat', "Order {$order->wonum} sudah tuntas dan tidak bisa dikirim ulang.");
        }

        $order->loadMissing('sto');
        $teknisi = null;
        $diminta = $request->integer('technician_id') ?: null;

        if ($diminta) {
            $teknisi = Technician::find($diminta);
            if (! $teknisi) {
                return back()->with('galat', 'Teknisi yang dipilih tidak ditemukan.');
            }
            if ($teknisi->status === 'offline') {
                return back()->with('galat', "Teknisi {$teknisi->nama} sedang offline, pilih teknisi lain.");
            }
            // Teknisi baru harus memegang Workzone order; teknisi yang sudah menempel boleh tetap dipakai.
            // Pencocokan memakai STO pivot ATAU field workzone teks pada teknisi.
            $cocokWorkzone = $order->sto_id && $teknisi->stos()->where('stos.id', $order->sto_id)->exists();
            if (! $cocokWorkzone && $order->sto?->kode && strcasecmp((string) $teknisi->workzone, (string) $order->sto->kode) === 0) {
                $cocokWorkzone = true;
            }
            if ($teknisi->id !== $order->technician_id && ! $cocokWorkzone) {
                $kode = $order->sto?->kode ?? '-';

                return back()->with('galat', "Teknisi {$teknisi->nama} tidak memegang Workzone {$kode}.");
            }
        } elseif (! $order->technician_id) {
            // Tanpa pilihan manual: pilih otomatis teknisi sesuai Workzone order.
            if (! $order->sto_id) {
                return back()->with('galat', "Order {$order->wonum} belum memiliki Workzone. Tentukan teknisinya lewat Edit.");
            }

            $teknisi = $this->pilihTeknisi($order->sto_id);
            if (! $teknisi) {
                $kode = $order->sto?->kode ?? '-';

                return back()->with('galat', "Tidak ada teknisi aktif untuk Workzone {$kode}. Tambahkan atau ubah status teknisi di menu Teknisi.");
            }
        }

        DB::transaction(function () use ($order, $teknisi) {
            $data = ['tahap' => 'terkirim'];
            if ($teknisi) {
                $data['technician_id'] = $teknisi->id;
            }

            $order->update($data);
            $order->steps()->firstOrCreate(
                ['step' => 'terkirim'],
                ['oleh_user_id' => auth()->id(), 'terjadi_at' => now(), 'catatan' => 'Dikirim dari Data monitoring.'],
            );
        });

        if ($teknisi) {
            return back()->with('sukses', "Order {$order->wonum} dikirim ke teknisi {$teknisi->nama} (Workzone {$order->sto?->kode}).");
        }

        return back()->with('sukses', "Order {$order->wonum} dikirim.");
    }

    /**
     * Teknisi aktif yang memegang STO/Workzone order. Teknisi "bertugas"
     * didahulukan, lalu yang beban order aktifnya paling sedikit.
     */
    private function pilihTeknisi(int $stoId): ?Technician
    {
        $stoKode = \App\Models\Sto::find($stoId)?->kode;
        return Technician::query()
            ->whereIn('status', ['bertugas', 'standby'])
            ->where(function ($q) use ($stoId, $stoKode) {
                $q->whereHas('stos', fn ($s) => $s->where('stos.id', $stoId));
                if ($stoKode) {
                    $q->orWhere('workzone', $stoKode);
                }
            })
            ->withCount(['orders as beban' => fn ($q) => $q->whereNotIn('tahap', ['selesai', 'dibatalkan'])])
            ->orderByRaw("CASE WHEN status = 'bertugas' THEN 0 ELSE 1 END")
            ->orderBy('beban')
            ->orderBy('id')
            ->first();
    }
}
