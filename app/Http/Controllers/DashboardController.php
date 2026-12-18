<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PerformanceSnapshot;
use App\Models\PerformanceTarget;
use App\Models\Technician;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dashboard master (Fieldstats) dari database Laravel.
 *
 * Bentuk props mengikuti payload prototipe Vite (src/data/dashboardDemo.js)
 * supaya tampilan bisa dipindahkan apa adanya:
 * - technicians: total/today (status bertugas)/ordered/idle/openOrders/areas.
 * - activity: WO selesai per hari (mingguan, target per hari) dan per minggu
 *   dalam bulan berjalan (bulanan, target per minggu).
 * - metrics: WO selesai bulan ini, SLA & TTI rata-rata dari snapshot periode
 *   aktif (jatuh ke bulan berjalan bila belum ada snapshot).
 * - overview: komposisi tahap order bulan ini vs minggu ini, persen selesai.
 * - challenges: SLA, WO per teknisi, tepat waktu dari snapshot/target aktif.
 * - output: WO selesai mingguan/bulanan (sama dengan activity).
 * - performance: baris snapshot per teknisi (tertinggi dulu, maks. 12 kartu).
 * - calendar: minggu berjalan nyata (Sen–Min) dari tanggal server.
 *
 * SLA snapshot adalah persen; target TTI snapshot dalam menit, ditampilkan
 * dalam jam (1 desimal) seperti prototipe. Skor sudah tersimpan di snapshot
 * (dihitung saat snapshot dibuat); halaman membaca apa adanya.
 */
class DashboardController extends Controller
{
    public function index(): RedirectResponse|Response
    {
        $t0 = microtime(true);
        $peran = request()->user()->peran;

        // Arahkan peran lapangan/HD seperti sebelumnya; dashboard hanya untuk
        // peran kantor.
        if ($peran === 'teknisi') {
            return redirect()->route('lapangan.order');
        }

        if ($peran === 'hd_psb') {
            return redirect()->route('hd.jenis', 'psb');
        }

        if ($peran === 'hd_daman') {
            return redirect()->route('hd.jenis', 'daman');
        }

        $now = Carbon::now();

        $response = Inertia::render('Dashboard', [
            'ringkasan' => $this->ringkasan($now),
            'aktivitas' => $this->aktivitas($now),
            'metrik' => $this->metrik($now),
            'statusOrder' => $this->statusOrder($now),
            'targetOperasional' => $this->targetOperasional($now),
            'keluaran' => $this->keluaran($now),
            'kalender' => $this->kalender($now),
            'performa' => $this->performa($now),
        ]);
        \Illuminate\Support\Facades\Log::info('dashboard.index ms=' . round((microtime(true) - $t0) * 1000));

        return $response;
    }

    /** Periode target aktif: bulan berjalan, atau yang terbaru sebelum itu. */
    protected function targetAktif(Carbon $now): ?PerformanceTarget
    {
        $periode = $now->format('Y-m');

        return PerformanceTarget::where('periode', '<=', $periode)
            ->orderByDesc('periode')
            ->first();
    }

    protected function orderSelesaiBulanIni(Carbon $now): int
    {
        return Order::where('tahap', 'selesai')
            ->whereBetween('selesai_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->count();
    }

    protected function ringkasan(Carbon $now): array
    {
        $total = Technician::count();
        $today = Technician::where('status', 'bertugas')->count();
        $orderedIds = Order::aktif()->whereNotNull('technician_id')->distinct()->pluck('technician_id');
        $ordered = $orderedIds->count();

        return [
            'total' => $total,
            'today' => $today,
            'ordered' => $ordered,
            'idle' => max(0, $total - $ordered),
            'openOrders' => Order::aktif()->count(),
            'areas' => Technician::whereNotNull('wilayah')->distinct()->count('wilayah'),
        ];
    }

    protected function aktivitas(Carbon $now): array
    {
        $target = $this->targetAktif($now);
        $targetHari = (int) ($target?->target_wo ?? 0);
        $targetMinggu = $targetHari * 7;

        // Mingguan: 7 hari Senin–Minggu minggu ini, WO selesai per hari.
        $awalMinggu = $now->copy()->startOfWeek(Carbon::MONDAY);
        $labelHari = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $perHari = Order::where('tahap', 'selesai')
            ->whereNotNull('selesai_at')
            ->whereBetween('selesai_at', [$awalMinggu, $awalMinggu->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay()])
            ->select(DB::raw('DATE(selesai_at) as hari'), DB::raw('COUNT(*) as jumlah'))
            ->groupBy(DB::raw('DATE(selesai_at)'))
            ->pluck('jumlah', 'hari');

        $mingguan = [];
        for ($i = 0; $i < 7; $i++) {
            $tgl = $awalMinggu->copy()->addDays($i);
            $nilai = (int) ($perHari[$tgl->toDateString()] ?? 0);
            $mingguan[] = [
                'day' => $labelHari[$i],
                'value' => $nilai,
                'percent' => $targetHari > 0 ? min(100, (int) round(($nilai / $targetHari) * 100)) : 0,
            ];
        }

        // Bulanan: 4 pekan dalam bulan berjalan (1–7, 8–14, 15–21, 22–akhir).
        $bulanan = [];
        for ($pekan = 0; $pekan < 4; $pekan++) {
            $dari = $now->copy()->startOfMonth()->addDays($pekan * 7);
            $sampai = $pekan < 3
                ? $dari->copy()->addDays(6)->endOfDay()
                : $now->copy()->endOfMonth();
            $nilai = Order::where('tahap', 'selesai')
                ->whereBetween('selesai_at', [$dari, $sampai])
                ->count();
            $bulanan[] = [
                'day' => 'W'.($pekan + 1),
                'value' => $nilai,
                'percent' => $targetMinggu > 0 ? min(100, (int) round(($nilai / $targetMinggu) * 100)) : 0,
            ];
        }

        return [
            'weekly' => ['target' => $targetHari, 'days' => $mingguan],
            'monthly' => ['target' => $targetMinggu, 'days' => $bulanan],
        ];
    }

    protected function metrik(Carbon $now): array
    {
        $target = $this->targetAktif($now);

        $sla = null;
        $ttiMenit = null;
        if ($target) {
            $agregat = PerformanceSnapshot::where('performance_target_id', $target->id)
                ->selectRaw('AVG(sla_persen) as sla, AVG(rata_tti_menit) as tti')
                ->first();
            $sla = $agregat?->sla !== null ? (float) $agregat->sla : null;
            $ttiMenit = $agregat?->tti !== null ? (float) $agregat->tti : null;
        }

        if ($sla === null) {
            $sla = $this->slaDariOrder($now);
        }
        if ($ttiMenit === null) {
            $ttiMenit = (float) (Order::where('tahap', 'selesai')
                ->whereBetween('selesai_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
                ->whereNotNull('durasi_tti')
                ->avg('durasi_tti') ?? 0) ?: null;
        }

        return [
            ['id' => 'closed', 'label' => 'Work order selesai', 'value' => $this->orderSelesaiBulanIni($now), 'unit' => 'WO'],
            ['id' => 'sla', 'label' => 'SLA terpenuhi', 'value' => $sla === null ? 0 : round($sla), 'unit' => '%'],
            ['id' => 'tti', 'label' => 'Rata-rata TTI', 'value' => $ttiMenit === null ? 0 : round($ttiMenit / 60, 1), 'unit' => 'jam'],
        ];
    }

    /**
     * SLA dari order langsung bila snapshot periode belum ada: persen WO
     * selesai bulan ini yang durasi TTI-nya tidak melebihi target tim
     * (fallback 180 menit bila target belum diatur).
     */
    protected function slaDariOrder(Carbon $now): ?float
    {
        $target = $this->targetAktif($now);
        $batasMenit = (int) ($target?->target_tti_menit ?? 0) ?: 180;

        $query = Order::where('tahap', 'selesai')
            ->whereBetween('selesai_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->whereNotNull('durasi_tti');

        $total = (clone $query)->count();
        if ($total === 0) {
            return null;
        }

        $terpenuhi = (clone $query)->where('durasi_tti', '<=', $batasMenit)->count();

        return ($terpenuhi / $total) * 100;
    }

    protected function komposisiStatus(Carbon $mulai, Carbon $sampai): array
    {
        $base = Order::where(function ($q) use ($mulai, $sampai) {
            $q->whereBetween('tanggal', [$mulai->toDateString(), $sampai->toDateString()])
                ->orWhereBetween('selesai_at', [$mulai, $sampai]);
        });

        $selesai = (clone $base)->where('tahap', 'selesai')->count();
        $proses = (clone $base)->whereIn('tahap', ['diterima', 'berangkat', 'pengerjaan'])->count();
        $menunggu = (clone $base)->where('tahap', 'terkirim')->count();
        $total = $selesai + $proses + $menunggu;

        $persen = $total > 0 ? (int) round(($selesai / $total) * 100) : 0;

        return [
            'progress' => $persen,
            'progressLabel' => "dari {$total} WO",
            'segments' => [
                ['id' => 'done', 'label' => 'Selesai', 'value' => $selesai, 'change' => 0, 'tone' => 'yellow'],
                ['id' => 'process', 'label' => 'Dalam proses', 'value' => $proses, 'change' => 0, 'tone' => 'blue'],
                ['id' => 'pending', 'label' => 'Menunggu', 'value' => $menunggu, 'change' => 0, 'tone' => 'neutral'],
            ],
        ];
    }

    protected function statusOrder(Carbon $now): array
    {
        return [
            'monthly' => $this->komposisiStatus(
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ),
            'weekly' => $this->komposisiStatus(
                $now->copy()->startOfWeek(Carbon::MONDAY),
                $now->copy()->endOfWeek(Carbon::SUNDAY),
            ),
        ];
    }

    protected function targetOperasional(Carbon $now): array
    {
        $target = $this->targetAktif($now);
        if (! $target) {
            return [];
        }

        $agregat = PerformanceSnapshot::where('performance_target_id', $target->id)
            ->selectRaw('AVG(sla_persen) as sla, AVG(closed_wo) as closed, AVG(tepat_waktu_persen) as tepat')
            ->first();

        $sla = $agregat?->sla !== null ? (float) $agregat->sla : ($this->slaDariOrder($now) ?? 0);

        return [
            [
                'id' => 'sla',
                'title' => 'SLA terpenuhi di atas '.((float) $target->target_sla_persen == (int) $target->target_sla_persen
                    ? (int) $target->target_sla_persen
                    : rtrim(rtrim(number_format((float) $target->target_sla_persen, 2, '.', ''), '0'), '.')).'%',
                'value' => round($sla),
                'goal' => (float) $target->target_sla_persen,
                'unit' => '%',
            ],
            [
                'id' => 'per-teknisi',
                'title' => 'Order selesai per teknisi',
                'value' => $agregat?->closed !== null ? (int) round((float) $agregat->closed) : 0,
                'goal' => (int) $target->target_wo,
                'unit' => ' WO',
            ],
            [
                'id' => 'tepat-waktu',
                'title' => 'Kunjungan tepat waktu',
                'value' => $agregat?->tepat !== null ? round((float) $agregat->tepat) : 0,
                'goal' => (float) $target->target_tepat_waktu_persen,
                'unit' => '%',
            ],
        ];
    }

    protected function keluaran(Carbon $now): array
    {
        $bulanan = $this->orderSelesaiBulanIni($now);
        $target = $this->targetAktif($now);
        $targetBulanan = (int) ($target?->target_wo ?? 0) * 30;

        $badgeBulanan = $targetBulanan > 0
            ? ($bulanan >= $targetBulanan ? 'Sesuai target' : 'Di bawah target')
            : 'Belum ada target';

        $awalMinggu = $now->copy()->startOfWeek(Carbon::MONDAY);
        $mingguan = Order::where('tahap', 'selesai')
            ->whereBetween('selesai_at', [$awalMinggu, $awalMinggu->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay()])
            ->count();
        $targetMingguan = (int) ($target?->target_wo ?? 0) * 7;
        $badgeMingguan = $targetMingguan > 0
            ? ($mingguan >= $targetMingguan ? 'Sesuai target' : 'Di bawah target')
            : 'Belum ada target';

        return [
            'monthly' => ['value' => $bulanan, 'unit' => 'WO', 'label' => 'Work order selesai', 'badge' => $badgeBulanan],
            'weekly' => ['value' => $mingguan, 'unit' => 'WO', 'label' => 'Work order selesai', 'badge' => $badgeMingguan],
        ];
    }

    protected function kalender(Carbon $now): array
    {
        return [
            'startDate' => $now->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            'activeDate' => $now->toDateString(),
        ];
    }

    protected function performa(Carbon $now): array
    {
        $target = $this->targetAktif($now);
        if (! $target) {
            return ['target' => 0, 'ttiTarget' => 0, 'average' => 0, 'rows' => []];
        }

        $snapshots = PerformanceSnapshot::with('technician')
            ->where('performance_target_id', $target->id)
            ->orderByDesc('skor')
            ->limit(12)
            ->get();

        $rows = $snapshots->map(function (PerformanceSnapshot $s, int $i) {
            $teknisi = $s->technician;

            return [
                'id' => (string) ($teknisi?->id ?? $s->id),
                'name' => $teknisi?->nama ?? 'Teknisi',
                'area' => $teknisi?->wilayah ?? '',
                'closed' => (int) $s->closed_wo,
                'sla' => round((float) $s->sla_persen),
                'punctuality' => round((float) $s->tepat_waktu_persen),
                'tti' => round(((float) $s->rata_tti_menit) / 60, 1),
                'score' => (int) $s->skor,
                'grade' => $s->predikat(),
                'tone' => match ($s->predikat()) {
                    'Sangat baik' => 'ok',
                    'Baik' => 'info',
                    'Cukup' => 'warn',
                    default => 'fail',
                },
                'rank' => $i + 1,
            ];
        })->values()->all();

        $average = $rows === []
            ? 0
            : (int) round(array_sum(array_column($rows, 'score')) / count($rows));

        return [
            'target' => (int) $target->target_wo,
            'ttiTarget' => round(((int) $target->target_tti_menit) / 60, 1),
            'average' => $average,
            'rows' => $rows,
        ];
    }
}
