<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Kelola akun pengguna (menu Pengguna master, khusus admin). */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $cari = trim((string) $request->query('q', ''));
        $peran = (string) $request->query('peran', '');

        $users = User::query()
            ->with(['technician:id,user_id,nama,kode,workzone'])
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($w) use ($cari) {
                    $w->where('name', 'like', "%{$cari}%")
                        ->orWhere('email', 'like', "%{$cari}%");
                });
            })
            ->when($peran !== '', fn ($q) => $q->where('peran', $peran))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'nama' => $u->name,
                'email' => $u->email,
                'peran' => $u->peran,
                'aktif' => (bool) $u->aktif,
                'teknisi' => $u->technician ? ['id' => $u->technician->id, 'nama' => $u->technician->nama, 'kode' => $u->technician->kode, 'workzone' => $u->technician->workzone] : null,
                'login_terakhir' => $u->login_terakhir_at?->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Pengguna/Index', [
            'users' => $users,
            'filter' => ['q' => $cari, 'peran' => $peran],
            'peranOpsi' => User::PERAN,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        // Jika akun teknisi dibuat dan dipilih workzone, sinkronkan ke teknisi yang tertaut (bila sudah ada).
        $workzone = $request->input('workzone');
        if ($user->peran === 'teknisi' && $user->technician && $workzone !== null) {
            $user->technician->update(['workzone' => $workzone === '' ? null : $workzone]);
        }

        return back()->with('sukses', "Akun {$user->name} dibuat.");
    }

    public function update(StoreUserRequest $request, User $user): RedirectResponse
    {
        $data = collect($request->validated())
            ->reject(fn ($v, $k) => $k === 'password' && empty($v))
            ->all();
        $user->update($data);

        // Sinkronkan Workzone ke teknisi yang tertaut (jika ada).
        $workzone = $request->input('workzone');
        if ($user->peran === 'teknisi' && $user->technician) {
            $user->technician->update(['workzone' => $workzone === '' ? null : $workzone]);
        }

        return back()->with('sukses', "Akun {$user->name} diperbarui.");
    }
}
