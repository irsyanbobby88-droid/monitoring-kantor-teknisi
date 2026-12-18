<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Tamu diarahkan ke portal sesuai area yang dituju:
        // /lapangan/* -> login teknisi, area kantor/HD -> login kantor, selain itu pemilih portal.
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('lapangan*')) {
                return route('login.teknisi');
            }

            if ($request->is(['dashboard*', 'monitoring*', 'teknisi*', 'telegram*', 'unggah*', 'pengguna*', 'hd*', 'profile*'])) {
                return route('login.kantor');
            }

            return route('login');
        });

        // Pengguna yang sudah masuk tidak kembali ke halaman login; kirim ke beranda
        // perannya sesuai guard portal yang sedang dibuka.
        $middleware->redirectUsersTo(function (Request $request) {
            $guard = $request->is('masuk-teknisi') ? 'teknisi' : 'kantor';
            $user = Auth::guard($guard)->user() ?? $request->user();

            return AuthenticatedSessionController::tujuanSetelahMasuk($user?->peran ?? 'viewer');
        });

        $middleware->alias([
            'peran' => \App\Http\Middleware\EnsureRole::class,
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
