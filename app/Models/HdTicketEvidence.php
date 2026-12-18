<?php

namespace App\Models;

use App\Support\HdSkema;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bukti satu langkah tiket: foto, titik GPS, atau foto yang membawa GPS. */
#[Fillable([
    'hd_ticket_id', 'jenis', 'foto_path', 'nama_file', 'mime', 'ukuran',
    'lat', 'lng', 'akurasi', 'sumber_gps', 'diambil_at', 'oleh_user_id',
])]
class HdTicketEvidence extends Model
{
    /** "evidence" tidak dijamakkan Eloquent, jadi nama tabel ditulis eksplisit. */
    protected $table = 'hd_ticket_evidences';

    protected function casts(): array
    {
        return [
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'akurasi' => 'decimal:2',
            'ukuran' => 'integer',
            'diambil_at' => 'datetime',
        ];
    }

    public function hdTicket(): BelongsTo
    {
        return $this->belongsTo(HdTicket::class);
    }

    public function oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'oleh_user_id');
    }

    /**
     * Bukti dianggap sah bila syarat jenisnya terpenuhi: bukti foto wajib punya
     * berkas, bukti lokasi wajib punya koordinat.
     */
    public function lengkap(): bool
    {
        $jenis = HdSkema::jenisBukti($this->hdTicket?->hd ?? '', $this->jenis);

        return match ($jenis) {
            'lokasi' => $this->lat !== null && $this->lng !== null,
            'foto' => $this->foto_path !== null && $this->foto_path !== '',
            default => false,
        };
    }
}
