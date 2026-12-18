<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTechnicianRequest;
use App\Models\Sto;
use App\Models\Technician;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Kelola data teknisi dan wilayah STO-nya (menu Teknisi master). */
class TechnicianController extends Controller
{
    public function index(Request $request): Response
    {
        $cari = trim((string) $request->query('q', ''));

        $technicians = Technician::query()
            ->with(['stos', 'user:id,name,email'])
            ->withCount(['orders as order_aktif_count' => fn ($q) => $q->whereNotIn('tahap', ['selesai', 'dibatalkan'])])
            ->withCount(['orders as order_selesai_count' => fn ($q) => $q->where('tahap', 'selesai')])
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($w) use ($cari) {
                    $w->where('nama', 'like', "%{$cari}%")
                        ->orWhere('kode', 'like', "%{$cari}%")
                        ->orWhere('wilayah', 'like', "%{$cari}%");
                });
            })
            ->orderBy('nama')
            ->get()
            ->map(fn (Technician $t) => [
                'id' => $t->id,
                'nama' => $t->nama,
                'kode' => $t->kode,
                'wilayah' => $t->wilayah,
                'workzone' => $t->workzone,
                'telepon' => $t->telepon,
                'status' => $t->status,
                'rating' => $t->rating,
                'catatan' => $t->catatan,
                'user' => $t->user ? ['id' => $t->user->id, 'name' => $t->user->name, 'email' => $t->user->email] : null,
                'stos' => $t->stos->map(fn ($s) => ['id' => $s->id, 'kode' => $s->kode, 'nama' => $s->nama, 'utama' => (bool) $s->pivot->utama])->values(),
                'order_aktif' => $t->order_aktif_count,
                'order_selesai' => $t->order_selesai_count,
            ]);

        return Inertia::render('Teknisi/Index', [
            'technicians' => $technicians,
            'filter' => ['q' => $cari],
            'stos' => Sto::orderBy('kode')->get(['id', 'kode', 'nama']),
            'usersTeknisi' => User::where('peran', 'teknisi')->orderBy('name')->get(['id', 'name', 'email']),
            'statusOpsi' => Technician::STATUS,
        ]);
    }

    public function store(StoreTechnicianRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $stoIds = $this->pivotSto($data['sto_ids'], $data['utama_sto_id'] ?? null);
        unset($data['sto_ids'], $data['utama_sto_id']);

        $technician = Technician::create($data);
        $technician->stos()->sync($stoIds);

        return back()->with('sukses', "Teknisi {$technician->nama} ditambahkan.");
    }

    public function update(StoreTechnicianRequest $request, Technician $technician): RedirectResponse
    {
        $data = $request->validated();
        $stoIds = $this->pivotSto($data['sto_ids'], $data['utama_sto_id'] ?? null);
        unset($data['sto_ids'], $data['utama_sto_id']);

        $technician->update($data);
        $technician->stos()->sync($stoIds);

        return back()->with('sukses', "Data teknisi {$technician->nama} diperbarui.");
    }

    /** @param list<int> $ids @return array<int, array{utama: bool}> */
    private function pivotSto(array $ids, mixed $utamaId): array
    {
        $utama = $utamaId ? (int) $utamaId : null;
        $pivot = [];
        foreach (array_values(array_unique($ids)) as $id) {
            $pivot[(int) $id] = ['utama' => $utama !== null && (int) $id === $utama];
        }
        // Bila utama tidak dipilih, pakai STO pertama.
        if ($utama === null && $pivot !== []) {
            $pertama = array_key_first($pivot);
            $pivot[$pertama]['utama'] = true;
        }
        return $pivot;
    }
}
