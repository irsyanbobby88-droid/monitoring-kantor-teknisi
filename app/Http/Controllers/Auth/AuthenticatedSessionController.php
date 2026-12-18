<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /** Halaman pilih portal masuk. */
    public function choose(): Response
    {
        return Inertia::render('Auth/PilihMasuk', [
            'status' => session('status'),
            'canResetPassword' => Route::has('password.request'),
            'modeDemo' => app()->environment('local'),
        ]);
    }

    /** Tampilan login aplikasi teknisi (portal lapangan). */
    public function createTeknisi(): Response
    {
        return Inertia::render('Auth/LoginTeknisi', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
            'modeDemo' => app()->environment('local'),
        ]);
    }

    /** Tampilan login dashboard backend (portal kantor/HD). */
    public function createKantor(): Response
    {
        return Inertia::render('Auth/LoginKantor', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
            'modeDemo' => app()->environment('local'),
        ]);
    }

    /** Proses login portal teknisi. */
    public function storeTeknisi(LoginRequest $request): RedirectResponse
    {
        return $this->authenticatePortal($request, 'teknisi');
    }

    /** Proses login portal dashboard kantor. */
    public function storeKantor(LoginRequest $request): RedirectResponse
    {
        return $this->authenticatePortal($request, 'kantor');
    }

    /**
     * Autentikasi lalu pastikan peran cocok dengan portal yang dipakai.
     * Akun yang salah portal ditolak dengan pesan jelas (bukan dialihkan diam-diam).
     */
    private function authenticatePortal(LoginRequest $request, string $portal): RedirectResponse
    {
        $guard = $portal === 'teknisi' ? 'teknisi' : 'kantor';
        $request->authenticate($guard);

        $user = Auth::guard($guard)->user();
        $boleh = $portal === 'teknisi'
            ? $user->peran === 'teknisi'
            : in_array($user->peran, ['admin', 'operator', 'hd_psb', 'hd_daman', 'viewer'], true);

        if (! $boleh) {
            // Hanya keluar dari guard portal ini; sesi portal lain tidak ikut dihapus.
            Auth::guard($guard)->logout();

            $pesan = $portal === 'teknisi'
                ? 'Akun ini bukan akun teknisi. Gunakan portal masuk dashboard kantor.'
                : 'Akun teknisi tidak bisa masuk dashboard kantor. Gunakan portal masuk teknisi.';

            return back()->withErrors(['email' => $pesan])->onlyInput('email');
        }

        $request->session()->regenerate();

        $intended = $request->session()->pull('url.intended');
        $path = $intended ? ltrim((string) parse_url($intended, PHP_URL_PATH), '/') : '';

        // Intended redirect hanya dipakai bila cocok dengan portal yang dipakai,
        // agar login teknisi tidak melempar akun kantor ke 403 (dan sebaliknya).
        if ($intended && ($portal === 'teknisi' ? str_starts_with($path, 'lapangan') : ! str_starts_with($path, 'lapangan'))) {
            return redirect($intended);
        }

        return redirect($this->tujuanSetelahMasuk($user->peran));
    }

    /** Tujuan default setelah masuk, mengikuti peran. */
    public static function tujuanSetelahMasuk(string $peran): string
    {
        return match ($peran) {
            'teknisi' => route('lapangan.order', absolute: false),
            'hd_psb' => route('hd.jenis', 'psb', absolute: false),
            'hd_daman' => route('hd.jenis', 'daman', absolute: false),
            default => route('dashboard', absolute: false),
        };
    }

    /**
     * Akhiri sesi satu portal saja. Sesi portal lain di peramban yang sama
     * tetap aktif, sehingga logout teknisi tidak mengeluarkan akun kantor.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $portal = $request->input('portal');

        if (! in_array($portal, ['teknisi', 'kantor'], true)) {
            $portal = Auth::guard('teknisi')->check() && ! Auth::guard('kantor')->check()
                ? 'teknisi'
                : 'kantor';
        }

        $guard = $portal === 'teknisi' ? 'teknisi' : 'kantor';
        $peran = Auth::guard($guard)->user()?->peran;

        Auth::guard($guard)->logout();

        $tujuan = match (true) {
            $portal === 'teknisi', $peran === 'teknisi' => route('login.teknisi'),
            $portal === 'kantor', in_array($peran, ['admin', 'operator', 'hd_psb', 'hd_daman', 'viewer'], true) => route('login.kantor'),
            default => route('login'),
        };

        return redirect($tujuan);
    }
}
