<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Target tim untuk satu bulan; menjadi acuan skor seluruh teknisi. */
#[Fillable(['periode', 'target_wo', 'target_tti_menit', 'target_sla_persen', 'target_tepat_waktu_persen'])]
class PerformanceTarget extends Model
{
    protected function casts(): array
    {
        return [
            'target_wo' => 'integer',
            'target_tti_menit' => 'integer',
            'target_sla_persen' => 'decimal:2',
            'target_tepat_waktu_persen' => 'decimal:2',
        ];
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(PerformanceSnapshot::class);
    }
}
