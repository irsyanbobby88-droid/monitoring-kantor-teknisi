<?php

namespace App\Models;

use App\Support\HdSkema;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tiket permintaan ke HD. Isian formulir per jenis HD disimpan di `data`,
 * sedangkan status dan tautan order dipakai untuk pencarian dan pelaporan.
 */
#[Fillable([
    'nomor', 'hd', 'sc_order', 'order_id', 'technician_id', 'status', 'status_hd', 'data',
    'status_manual', 'dikirim_at', 'diambil_at', 'selesai_at', 'batal_at',
    'diambil_oleh_user_id', 'selesai_oleh_user_id', 'batal_alasan', 'catatan_hd',
    'catatan_psb', 'catatan_daman', 'dialihkan_daman_at', 'daman_diambil_at',
    'daman_selesai_at', 'daman_oleh_user_id',
])]
class HdTicket extends Model
{
    /** Status yang masih menahan order dan belum tuntas. */
    public const AKTIF = ['terkirim', 'diproses', 'menunggu_daman', 'diproses_daman', 'kembali_psb'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'status_manual' => 'boolean',
            'dikirim_at' => 'datetime',
            'diambil_at' => 'datetime',
            'selesai_at' => 'datetime',
            'batal_at' => 'datetime',
            'dialihkan_daman_at' => 'datetime',
            'daman_diambil_at' => 'datetime',
            'daman_selesai_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(HdTicketEvidence::class);
    }

    public function diambilOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diambil_oleh_user_id');
    }

    public function selesaiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'selesai_oleh_user_id');
    }

    public function damanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'daman_oleh_user_id');
    }

    public function scopeMilik(Builder $query, Technician $technician): Builder
    {
        return $query->where('technician_id', $technician->id);
    }

    /** Tiket yang masih menahan order: sudah dikirim dan belum tuntas. */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', self::AKTIF);
    }

    public function masihAktif(): bool
    {
        return in_array($this->status, self::AKTIF, true);
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'draft' => 'Draf',
            'terkirim' => 'Dikirim ke HD',
            'diproses' => 'Sedang dikerjakan HD',
            'menunggu_daman' => 'Menunggu HD DAMAN',
            'diproses_daman' => 'Sedang dikerjakan HD DAMAN',
            'kembali_psb' => 'Kembali ke HD PSB',
            'selesai' => 'Selesai HD',
            'dibatalkan' => 'Dibatalkan HD',
            default => $this->status,
        };
    }

    /**
     * ID bukti yang belum ada atau isinya belum sah. Tiket hanya boleh dikirim
     * ke HD bila daftar ini kosong.
     *
     * @return list<string>
     */
    public function buktiKurang(): array
    {
        $terkumpul = $this->evidences->filter->lengkap()->pluck('jenis')->all();

        return HdSkema::buktiKurang($this->hd, $terkumpul);
    }

    /** Isian wajib (mis. ALASAN REVOKE pada DAMAN) yang masih kosong. */
    public function fieldKurang(): array
    {
        return array_values(array_filter(
            HdSkema::fieldWajib($this->hd),
            fn (string $kunci) => trim((string) ($this->data[$kunci] ?? '')) === '',
        ));
    }

    public function bolehDikirim(): bool
    {
        return $this->fieldKurang() === [] && $this->buktiKurang() === [];
    }

    /**
     * Nomor tiket berikutnya untuk hari ini: TKT-DAMAN-20261211-001.
     * Panggil di dalam transaksi dan tangani unique constraint bila dua
     * teknisi menyimpan pada saat yang sama.
     */
    public static function nomorBerikutnya(string $hd, ?\DateTimeInterface $waktu = null): string
    {
        $tanggal = ($waktu ?? now())->format('Ymd');
        $awalan = "TKT-{$hd}-{$tanggal}-";
        $terakhir = static::where('nomor', 'like', $awalan.'%')->orderByDesc('nomor')->value('nomor');
        $urut = $terakhir ? ((int) substr($terakhir, -3)) + 1 : 1;

        return $awalan.str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }
}
