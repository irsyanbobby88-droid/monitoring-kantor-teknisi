<?php

namespace App\Support;

use App\Models\User;

/**
 * Satu bentuk data untuk lonceng teknisi: dipakai props Inertia saat halaman
 * dimuat dan endpoint polling agar keduanya tidak pernah berbeda.
 */
final class NotifikasiLapangan
{
    public const BATAS = 15;

    public static function untuk(User $user): array
    {
        return [
            'daftar' => $user->notifications()
                ->latest()
                ->limit(self::BATAS)
                ->get()
                ->map(fn ($n) => [
                    'id' => $n->id,
                    'data' => $n->data,
                    'dibaca' => $n->read_at !== null,
                    'waktu' => $n->created_at?->format('d/m/Y H:i'),
                ])
                ->values()
                ->all(),
            'baru' => $user->unreadNotifications()->count(),
        ];
    }
}
