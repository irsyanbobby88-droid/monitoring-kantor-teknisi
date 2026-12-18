<?php

namespace App\Http\Middleware;

use App\Support\NotifikasiLapangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $this->penggunaPortal($request);

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
            ],
            // Penanda lingkungan lokal untuk menampilkan pintasan akun demo.
            'modeDemo' => app()->environment('local'),
            'flash' => [
                'sukses' => fn () => $request->session()->get('sukses'),
                'galat' => fn () => $request->session()->get('galat'),
                'unggah_detail' => fn () => $request->session()->get('unggah_detail'),
            ],
            // Lonceng di aplikasi lapangan: hanya untuk teknisi, berisi
            // kabar terakhir dari tim HD beserta jumlah yang belum dibaca.
            'notifikasi' => function () use ($user) {
                if (! $user || $user->peran !== 'teknisi') {
                    return ['daftar' => [], 'baru' => 0];
                }

                return NotifikasiLapangan::untuk($user);
            },
        ];
    }

    /** Pengguna aktif mengikuti portal halaman: lapangan memakai guard teknisi, sisanya kantor. */
    private function penggunaPortal(Request $request)
    {
        if ($request->is('lapangan', 'lapangan/*')) {
            return Auth::guard('teknisi')->user();
        }

        return Auth::guard('kantor')->user();
    }
}
