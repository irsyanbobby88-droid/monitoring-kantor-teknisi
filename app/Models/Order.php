<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Work order dari Data monitoring. `tahap` menyimpan posisi terakhir, sedangkan
 * order_steps menyimpan riwayat lengkapnya.
 */
#[Fillable([
    'wonum', 'sto_id', 'technician_id', 'customer_name', 'package_name', 'sc_order',
    'service_num', 'tsel', 'odp', 'lat_odp', 'lng_odp', 'sumber', 'tahap', 'hd',
    'foto_laporan_url', 'status_bima', 'tanggal', 'status_date', 'engineer_memo',
    'durasi_tti', 'batal_alasan', 'diterima_at', 'selesai_at',
    'data_bima', 'data_kpro',
])]
class Order extends Model
{
    /** Urutan tahap normal; dibatalkan berdiri di luar urutan. */
    public const TAHAP = ['terkirim', 'diterima', 'berangkat', 'pengerjaan', 'selesai'];

    public const DIBATALKAN = 'dibatalkan';

    protected function casts(): array
    {
        return [
            'lat_odp' => 'decimal:7',
            'lng_odp' => 'decimal:7',
            'durasi_tti' => 'decimal:2',
            'tanggal' => 'date',
            'status_date' => 'date',
            'diterima_at' => 'datetime',
            'selesai_at' => 'datetime',
            'data_bima' => 'array',
            'data_kpro' => 'array',
        ];
    }

    public function sto(): BelongsTo
    {
        return $this->belongsTo(Sto::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(OrderStep::class)->orderBy('terjadi_at');
    }

    /** Semua tiket HD yang pernah dibuat untuk order ini. */
    public function hdTickets(): HasMany
    {
        return $this->hasMany(HdTicket::class);
    }

    /**
     * Tiket terbaru order ini. Order bisa mengajukan HD lagi setelah tiket
     * sebelumnya dibatalkan, jadi yang ditampilkan adalah yang paling akhir.
     */
    public function hdTicket(): HasOne
    {
        return $this->hasOne(HdTicket::class)->latestOfMany();
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereNotIn('tahap', ['selesai', self::DIBATALKAN]);
    }

    public function progresPersen(): int
    {
        $posisi = array_search($this->tahap, self::TAHAP, true);

        return $posisi === false ? 0 : (int) round((($posisi + 1) / count(self::TAHAP)) * 100);
    }

    /** Tahap berikutnya, atau null bila sudah selesai/dibatalkan. */
    public function tahapBerikut(): ?string
    {
        $posisi = array_search($this->tahap, self::TAHAP, true);
        if ($posisi === false || $posisi === count(self::TAHAP) - 1) {
            return null;
        }

        return self::TAHAP[$posisi + 1];
    }

    public function sudahTuntas(): bool
    {
        return in_array($this->tahap, ['selesai', self::DIBATALKAN], true);
    }

    /** Nilai mentah BIMA/KPRO pertama yang terisi (BIMA lebih dulu, tidak disamarkan). */
    public function nilaiMentah(array $kunci): ?string
    {
        foreach (['data_bima', 'data_kpro'] as $sumber) {
            $data = $this->{$sumber} ?? [];
            if (! is_array($data)) continue;
            foreach ($kunci as $k) {
                $nilai = $data[strtoupper($k)] ?? $data[$k] ?? null;
                if (is_string($nilai) && trim($nilai) !== '' && trim($nilai) !== '-') {
                    return trim($nilai);
                }
            }
        }

        return null;
    }

    /** SC Order untuk tampilan: utamakan ORDERIDTSEL / token berawalan AO, MO, atau DO. */
    public function scOrderTampil(): ?string
    {
        $kandidat = [
            $this->nilaiMentah(['ORDERIDTSEL']),
            $this->sc_order,
            $this->nilaiMentah(['SCORDERNO', 'SCORDERNOTRACKIDCSRMNO']),
        ];

        foreach ($kandidat as $teks) {
            if (! $teks) continue;
            if (preg_match('/(?:^|[^A-Za-z0-9])((?:AO|MO|DO)[A-Za-z0-9]+)/i', $teks, $cocok)) {
                return $cocok[1];
            }
        }

        return $this->sc_order ?: $this->nilaiMentah(['ORDERIDTSEL']);
    }
}
