<?php

namespace App\Http\Controllers;

use App\Models\HdTicket;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Notifikasi Telegram dari aplikasi master (menu Telegram).
 * Kiriman dibuat sebagai draf teks yang bisa diuji/dikirim lewat bot bila
 * token disetel; tanpa token, halaman hanya menampilkan pratinjau pesan.
 */
class TelegramController extends Controller
{
    public function index(Request $request): Response
    {
        $tokenAda = filled(config('services.telegram.bot_token'));
        $chatId = (string) config('services.telegram.chat_id', '');

        $ringkasan = [
            'order_aktif' => Order::whereNotIn('tahap', ['selesai', 'dibatalkan'])->count(),
            'hd_terkirim' => HdTicket::where('status', 'terkirim')->count(),
            'hd_diproses' => HdTicket::whereIn('status', ['diproses', 'diproses_daman'])->count(),
            'hd_menunggu_daman' => HdTicket::where('status', 'menunggu_daman')->count(),
        ];

        $pratinjau = $this->pratinjau(
            $ringkasan,
            HdTicket::with(['technician', 'order.sto'])
                ->whereIn('status', ['terkirim', 'menunggu_daman'])
                ->orderBy('created_at')
                ->limit(5)
                ->get()
                ->map(fn (HdTicket $t) => [
                    'nomor' => $t->nomor,
                    'hd' => $t->hd,
                    'status' => $t->status,
                    'teknisi' => $t->technician?->nama,
                    'wonum' => $t->order?->wonum,
                    'sto' => $t->order?->sto?->kode,
                    'dibuat' => $t->created_at?->format('d/m/Y H:i'),
                ])
                ->all()
        );

        return Inertia::render('Telegram/Index', [
            'tokenAda' => $tokenAda,
            'chatId' => $chatId !== '' ? $chatId : null,
            'ringkasan' => $ringkasan,
            'pratinjau' => $pratinjau,
        ]);
    }

    /** Uji token bot tanpa mengirim pesan sungguhan. */
    public function uji(Request $request)
    {
        $request->validate(['token' => ['required', 'string', 'max:200']]);
        $token = (string) $request->input('token');

        try {
            $resp = Http::timeout(10)->get("https://api.telegram.org/bot{$token}/getMe");
            if (! $resp->successful()) {
                return back()->with('galat', 'Token ditolak Telegram (HTTP '.$resp->status().').');
            }
            $bot = $resp->json('result');
            $nama = $bot['first_name'] ?? $bot['username'] ?? 'bot';
            return back()->with('sukses', "Token valid, terhubung ke bot {$nama}.");
        } catch (\Throwable $e) {
            return back()->with('galat', 'Tidak bisa menghubungi Telegram: '.$e->getMessage());
        }
    }

    private function pratinjau(array $ringkasan, array $antrean): string
    {
        $baris = [
            '*Fieldstats — Ringkasan*',
            "Order aktif: {$ringkasan['order_aktif']}",
            "HD baru masuk: {$ringkasan['hd_terkirim']} · sedang diproses: {$ringkasan['hd_diproses']} · menunggu DAMAN: {$ringkasan['hd_menunggu_daman']}",
            '',
        ];
        if ($antrean === []) {
            $baris[] = 'Tidak ada antrean HD yang menunggu.';
        } else {
            $baris[] = '*Antrean menunggu:*';
            foreach ($antrean as $t) {
                $baris[] = "• {$t['nomor']} ({$t['hd']}) — {$t['status']} · {$t['teknisi']} · {$t['wonum']} · {$t['sto']}";
            }
        }
        return implode("\n", $baris);
    }
}
