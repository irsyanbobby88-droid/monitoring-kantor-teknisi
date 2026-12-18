<?php

namespace App\Notifications;

use App\Models\HdTicket;
use Illuminate\Notifications\Notification;

/**
 * Kabar untuk teknisi saat tim HD mengambil, menyelesaikan, atau membatalkan
 * tiketnya. Disimpan di tabel `notifications` supaya tetap ada walau teknisi
 * sedang menutup aplikasi (notifikasi dalam aplikasi, bukan push).
 */
class TiketHdDiperbarui extends Notification
{
    public function __construct(
        private readonly HdTicket $tiket,
        private readonly string $aksi,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $nomor = $this->tiket->nomor;
        $hd = $this->tiket->hd;
        $catatan = $this->tiket->catatan_hd;

        [$judul, $pesan] = match ($this->aksi) {
            'ambil' => [
                "Tiket {$nomor} diambil HD",
                "HD {$hd} mulai memproses tiket ini. Status di halaman order ikut diperbarui.",
            ],
            'selesai' => [
                "Tiket {$nomor} selesai",
                trim("HD {$hd} menyelesaikan tiket ini. {$catatan}"),
            ],
            default => [
                "Tiket {$nomor} dibatalkan HD",
                trim("HD {$hd} membatalkan tiket ini. {$catatan}"),
            ],
        };

        return [
            'tiket_id' => $this->tiket->id,
            'nomor' => $nomor,
            'hd' => $hd,
            'aksi' => $this->aksi,
            'judul' => $judul,
            'pesan' => $pesan,
            'catatan' => $catatan,
            'wonum' => $this->tiket->order?->wonum,
        ];
    }
}
