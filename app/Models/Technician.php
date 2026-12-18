<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Teknisi lapangan. Akun login (users) tertaut lewat user_id supaya order dan
 * tiket bisa disaring ke pemiliknya tanpa mencocokkan nama.
 */
#[Fillable(['user_id', 'kode', 'nama', 'wilayah', 'workzone', 'telepon', 'status', 'rating', 'catatan'])]
class Technician extends Model
{
    public const STATUS = ['bertugas', 'standby', 'offline'];

    protected function casts(): array
    {
        return [
            'rating' => 'decimal:1',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stos(): BelongsToMany
    {
        return $this->belongsToMany(Sto::class, 'technician_sto')
            ->withPivot('utama');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function hdTickets(): HasMany
    {
        return $this->hasMany(HdTicket::class);
    }

    public function performanceSnapshots(): HasMany
    {
        return $this->hasMany(PerformanceSnapshot::class);
    }

    /** Teknisi yang masih bisa menerima order baru. */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', ['bertugas', 'standby']);
    }

    /** Teknisi cadangan memegang banyak STO dan tidak punya sektor utama. */
    public function cadangan(): bool
    {
        return $this->stos()->count() > 4;
    }
}
