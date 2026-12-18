<?php

namespace App\Http\Requests;

use App\Models\Technician;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Menyimpan atau mengubah data teknisi beserta wilayah STO-nya. */
class StoreTechnicianRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Pengaturan teknisi hanya untuk admin; aturan sesungguhnya dipasang
        // di policy/middleware saat controller dibuat.
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $technician = $this->route('technician');
        $id = $technician instanceof Technician ? $technician->id : null;

        return [
            'nama' => ['required', 'string', 'min:3', 'max:120'],
            'kode' => ['required', 'string', 'max:30', Rule::unique('technicians', 'kode')->ignore($id)],
            'user_id' => [
                'nullable', 'integer', 'exists:users,id',
                Rule::unique('technicians', 'user_id')->ignore($id),
            ],
            'wilayah' => ['nullable', 'string', 'max:120'],
            'workzone' => ['nullable', 'string', 'max:120'],
            'telepon' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-()]{6,}$/'],
            'status' => ['required', Rule::in(Technician::STATUS)],
            'rating' => ['nullable', 'numeric', 'between:0,5'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'sto_ids' => ['required', 'array', 'min:1'],
            'sto_ids.*' => ['integer', 'distinct', 'exists:stos,id'],
            'utama_sto_id' => ['nullable', 'integer', Rule::in($this->input('sto_ids', []))],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama teknisi wajib diisi.',
            'kode.unique' => 'Kode teknisi sudah dipakai teknisi lain.',
            'user_id.unique' => 'Akun ini sudah tertaut ke teknisi lain.',
            'telepon.regex' => 'Nomor telepon tidak valid, mis. +62 812-1100-2211.',
            'sto_ids.required' => 'Pilih minimal satu STO untuk teknisi ini.',
            'utama_sto_id.in' => 'STO utama harus termasuk STO yang dipilih.',
        ];
    }
}
