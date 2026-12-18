<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Angka dasar dan hasil hitung performa satu teknisi pada satu periode. */
#[Fillable([
    'performance_target_id', 'technician_id', 'closed_wo', 'sla_persen',
    'tepat_waktu_persen', 'rata_tti_menit', 'skor', 'peringkat', 'dihitung_at',
])]
class PerformanceSnapshot extends Model
{
    protected function casts(): array
    {
        return [
            'closed_wo' => 'integer',
            'sla_persen' => 'decimal:2',
            'tepat_waktu_persen' => 'decimal:2',
            'rata_tti_menit' => 'decimal:2',
            'skor' => 'integer',
            'peringkat' => 'integer',
            'dihitung_at' => 'datetime',
        ];
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(PerformanceTarget::class, 'performance_target_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }

    /** Predikat yang sama dengan tampilan dashboard, dari skor tersimpan. */
    public function predikat(): string
    {
        return match (true) {
            $this->skor >= 90 => 'Sangat baik',
            $this->skor >= 80 => 'Baik',
            $this->skor >= 70 => 'Cukup',
            default => 'Perlu pendampingan',
        };
    }
}
