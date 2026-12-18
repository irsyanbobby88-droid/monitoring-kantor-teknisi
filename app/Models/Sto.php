<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Sektor kerja (Kebumen, Pekalongan, ...) sebagai acuan teknisi dan order. */
#[Fillable(['kode', 'nama'])]
class Sto extends Model
{
    public function technicians(): BelongsToMany
    {
        return $this->belongsToMany(Technician::class, 'technician_sto')
            ->withPivot('utama');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
