<?php

namespace App\Http\Requests;

use App\Models\HdTicket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Aksi tim HD: ambil tiket, alihkan PSB ke DAMAN untuk pelurusan, selesaikan
 * di DAMAN, lalu PSB mengonfirmasi dan menutup tiket. Perpindahan status
 * dibatasi agar tidak melompat.
 */
class UpdateHdTicketStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'aksi' => ['nullable', Rule::in([
                'ambil', 'minta_daman', 'ambil_daman', 'selesai_daman', 'selesai', 'batal',
            ])],
            'status_hd' => ['nullable', 'string', 'in:PROGRES,FALLOUT,CLOSED,PS,BATAL ACT,COMPLETED'],
            'catatan' => [
                'nullable', 'string', 'max:2000', 'min:3',
                'required_if:aksi,minta_daman,selesai_daman,selesai,batal',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'aksi.in' => 'Aksi HD tidak dikenal.',
            'catatan.required_if' => 'Tulis keterangan untuk teknisi, permintaan pelurusan, atau hasil pengerjaan.',
            'catatan.min' => 'Keterangan terlalu singkat.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $tiket = $this->route('hd_ticket');
                if (! $tiket instanceof HdTicket) {
                    return;
                }

                $aksi = (string) $this->input('aksi');
                if ($aksi === '' && ! $this->filled('status_hd')) {
                    return;
                }
                if ($aksi === '' && $this->filled('status_hd')) {
                    return;
                }
                $valid = match ($aksi) {
                    'ambil' => $tiket->status === 'terkirim',
                    'minta_daman' => $tiket->hd === 'PSB' && $tiket->status === 'diproses',
                    'ambil_daman' => $tiket->status === 'menunggu_daman',
                    'selesai_daman' => $tiket->status === 'diproses_daman',
                    'selesai' => $tiket->hd === 'PSB'
                        ? in_array($tiket->status, ['diproses', 'kembali_psb'], true)
                        : $tiket->status === 'diproses',
                    'batal' => in_array($tiket->status, HdTicket::AKTIF, true),
                    default => false,
                };

                if (! $valid) {
                    $validator->errors()->add(
                        'aksi',
                        "Tiket berstatus \"{$tiket->labelStatus()}\" tidak bisa diproses dengan aksi ini.",
                    );

                    return;
                }

                // Akun HD PSB dan HD DAMAN hanya boleh memproses tiket dan
                // aksi milik timnya masing-masing.
                $boleh = match ($this->user()?->peran) {
                    'admin', 'operator' => true,
                    'hd_psb' => $tiket->hd !== 'DAMAN'
                        && in_array($aksi, ['ambil', 'minta_daman', 'selesai', 'batal'], true),
                    'hd_daman' => $tiket->hd === 'DAMAN'
                        ? in_array($aksi, ['ambil', 'selesai', 'batal'], true)
                        : (in_array($tiket->status, ['menunggu_daman', 'diproses_daman'], true)
                            && in_array($aksi, ['ambil_daman', 'selesai_daman', 'batal'], true)),
                    default => false,
                };

                if (! $boleh) {
                    $validator->errors()->add(
                        'aksi',
                        'Peran akun ini tidak boleh memproses tiket tersebut.',
                    );
                }
            },
        ];
    }
}
