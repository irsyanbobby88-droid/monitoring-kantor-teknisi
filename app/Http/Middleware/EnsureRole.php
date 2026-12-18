<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Membatasi rute ke peran tertentu, mis. `peran:admin,operator`. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        if (! $user || ! $user->aktif) {
            abort(403, 'Akun ini tidak aktif.');
        }

        if ($peran !== [] && ! in_array($user->peran, $peran, true)) {
            abort(403, 'Peran akun ini tidak boleh membuka halaman tersebut.');
        }

        return $next($request);
    }
}
