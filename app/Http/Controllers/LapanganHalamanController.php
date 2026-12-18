<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PerformanceTarget;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tab pelengkap aplikasi lapangan: Performance, HD, About, dan Profil.
 * Semua membaca data milik teknisi yang sedang masuk.
 */
class LapanganHalamanController extends Controller
{
    public function performance(Request $request): Response
    {
        $teknisi = $this->teknisi($request);

        $orders = Order::query()
            ->where('technician_id', $teknisi->id)
            ->get(['wonum', 'tahap', 'durasi_tti', 'selesai_at']);

        $selesai = $orders->where('tahap', 'selesai');
        $target = PerformanceTarget::where('periode', now()->format('Y-m'))->first();

        return Inertia::render('Lapangan/Performance', [
            'teknisi' => ['nama' => $teknisi->nama, 'kode' => $teknisi->kode],
            'ringkasan' => [
                'total' => $orders->count(),
                'selesai' => $selesai->count(),
                'aktif' => $orders->whereNotIn('tahap', ['selesai', 'dibatalkan'])->count(),
                'tiket_aktif' => $teknisi->hdTickets()
                    ->whereIn('status', ['draft', ...\App\Models\HdTicket::AKTIF])
                    ->count(),
                'rata_tti' => round((float) $selesai->avg('durasi_tti'), 1),
                'target_wo' => $target?->target_wo ?? 0,
                'target_tti' => $target?->target_tti_menit ?? 0,
                'capaian' => $target && $target->target_wo > 0
                    ? (int) round(min(100, ($selesai->count() / $target->target_wo) * 100))
                    : 0,
            ],
            'terakhir' => $selesai
                ->sortByDesc('selesai_at')
                ->take(5)
                ->map(fn (Order $order) => [
                    'wonum' => $order->wonum,
                    'selesai' => $order->selesai_at?->format('d/m/Y'),
                ])
                ->values(),
        ]);
    }

    public function hd(Request $request): Response
    {
        $teknisi = $this->teknisi($request);

        $tiket = $teknisi->hdTickets()
            ->with(['order', 'evidences'])
            ->latest('id')
            ->get();

        return Inertia::render('Lapangan/Hd', [
            'teknisi' => ['nama' => $teknisi->nama],
            'tiket' => $tiket->map(fn ($baris) => [
                'id' => $baris->id,
                'nomor' => $baris->nomor,
                'jenis' => $baris->hd,
                'status' => $baris->status,
                'status_label' => $baris->labelStatus(),
                'catatan_hd' => $baris->catatan_hd,
                'catatan_psb' => $baris->catatan_psb,
                'catatan_daman' => $baris->catatan_daman,
                'batal_alasan' => $baris->batal_alasan,
                'dikirim_at' => $baris->dikirim_at?->format('d/m/Y H:i'),
                'dialihkan_daman_at' => $baris->dialihkan_daman_at?->format('d/m/Y H:i'),
                'daman_selesai_at' => $baris->daman_selesai_at?->format('d/m/Y H:i'),
                'selesai_at' => $baris->selesai_at?->format('d/m/Y H:i'),
                'jumlah_bukti' => $baris->evidences->count(),
                'order' => [
                    'wonum' => $baris->order?->wonum,
                    'pelanggan' => $baris->order?->customer_name,
                ],
            ])->values(),
        ]);
    }

    public function about(Request $request): Response
    {
        $this->teknisi($request);

        return Inertia::render('Lapangan/About', [
            'versi' => 'Fase 0 — Laravel + Inertia',
        ]);
    }

    public function profil(Request $request): Response
    {
        $teknisi = $this->teknisi($request);
        $user = $request->user();

        return Inertia::render('Lapangan/Profil', [
            'akun' => [
                'nama' => $user->name,
                'email' => $user->email,
                'peran' => $user->peran,
            ],
            'teknisi' => [
                'nama' => $teknisi->nama,
                'kode' => $teknisi->kode,
                'wilayah' => $teknisi->wilayah,
                'telepon' => $teknisi->telepon,
                'status' => $teknisi->status,
                'sto' => $teknisi->stos()->pluck('kode'),
                'rating' => $teknisi->rating,
            ],
        ]);
    }

    private function teknisi(Request $request): \App\Models\Technician
    {
        $teknisi = $request->user()->technician;
        abort_unless($teknisi, 403, 'Akun ini belum tertaut ke profil teknisi.');

        return $teknisi;
    }
}
