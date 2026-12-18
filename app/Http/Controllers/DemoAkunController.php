<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman bantuan demo, khusus lingkungan lokal: daftar akun hasil seeder
 * yang bisa dipakai masuk dengan satu klik. Di luar lokal halaman ini 404,
 * dan hanya akun berdomain @kantor.test yang boleh dipakai di sini.
 */
class DemoAkunController extends Controller
{
    private const DOMAIN = '@kantor.test';

    public function index(): Response
    {
        $this->pastikanLokal();

        return Inertia::render('Auth/DemoAkun', [
            'akun' => User::query()
                ->where('email', 'like', '%'.self::DOMAIN)
                ->orderBy('id')
                ->get(['id', 'name', 'email', 'peran', 'aktif'])
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'nama' => $user->name,
                    'email' => $user->email,
                    'peran' => $user->peran,
                    'label_peran' => match ($user->peran) {
                        'admin' => 'Admin kantor',
                        'operator' => 'Tim HD',
                        'hd_psb' => 'Tim HD PSB',
                        'hd_daman' => 'Tim HD DAMAN',
                        'teknisi' => 'Teknisi lapangan',
                        default => ucfirst((string) $user->peran),
                    },
                    'aktif' => (bool) $user->aktif,
                    'masuk_url' => route('demo.akun.masuk', $user),
                ])
                ->values(),
        ]);
    }

    public function masuk(Request $request, User $user): RedirectResponse
    {
        $this->pastikanLokal();

        abort_unless(str_ends_with((string) $user->email, self::DOMAIN) && $user->aktif, 404);

        // Login hanya ke guard portal yang sesuai agar sesi portal lain tetap utuh.
        $guard = $user->peran === 'teknisi' ? 'teknisi' : 'kantor';
        Auth::guard($guard)->login($user, true);
        $request->session()->regenerate();

        return redirect(AuthenticatedSessionController::tujuanSetelahMasuk($user->peran));
    }

    private function pastikanLokal(): void
    {
        abort_unless(app()->environment('local'), 404);
    }
}
