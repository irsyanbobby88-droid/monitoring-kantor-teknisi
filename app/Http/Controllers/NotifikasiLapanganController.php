<?php

namespace App\Http\Controllers;

use App\Support\NotifikasiLapangan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Notifikasi milik teknisi hanya boleh diubah oleh pemiliknya. Kedua aksi
 * mengembalikan ke halaman asal agar panel lonceng tidak berpindah tempat.
 */
class NotifikasiLapanganController extends Controller
{
    /** Dipanggil polling lonceng; bentuknya sama dengan props Inertia. */
    public function daftar(Request $request): JsonResponse
    {
        return response()->json(NotifikasiLapangan::untuk($request->user()))
            ->header('Cache-Control', 'no-store');
    }

    public function tandai(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        $this->pastikanPemilik($request, $notification);
        $notification->markAsRead();

        return back();
    }

    public function semua(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    private function pastikanPemilik(Request $request, DatabaseNotification $notification): void
    {
        $user = $request->user();

        abort_unless(
            $notification->notifiable_type === $user::class
                && (int) $notification->notifiable_id === $user->id,
            403,
            'Notifikasi ini bukan milik Anda.',
        );
    }
}
