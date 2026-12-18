<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Master ODP hasil unggah berkas di halaman Unggah data. `data` menyimpan
 * seluruh kolom mentah berkas agar header apa pun tetap terbaca.
 */
#[Fillable(['kode', 'nama', 'sto', 'lat', 'lng', 'data'])]
class Odp extends Model
{
    protected function casts(): array
    {
        return [
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'data' => 'array',
        ];
    }
}
