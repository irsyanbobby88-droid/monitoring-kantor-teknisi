<?php

namespace App\Http\Requests;

use App\Models\Technician;
use App\Support\HdSkema;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Mencatat order dari unggahan Data monitoring maupun input manual. */
class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'wonum' => ['required', 'string', 'max:40', 'unique:orders,wonum'],
            'sto_id' => ['nullable', 'integer', 'exists:stos,id'],
            'technician_id' => ['nullable', 'integer', 'exists:technicians,id'],
            'customer_name' => ['required', 'string', 'max:150'],
            'package_name' => ['nullable', 'string', 'max:80'],
            'sc_order' => ['nullable', 'string', 'max:60'],
            'service_num' => ['nullable', 'string', 'max:40'],
            'tsel' => ['nullable', 'string', 'max:40'],
            'odp' => ['nullable', 'string', 'max:100'],
            'lat_odp' => ['nullable', 'numeric', 'between:-90,90'],
            'lng_odp' => ['nullable', 'numeric', 'between:-180,180'],
            'sumber' => ['nullable', 'string', 'max:30'],
            // Jenis HD hanya boleh salah satu yang dikenal HdSkema.
            'hd' => ['nullable', Rule::in(HdSkema::HD)],
            // Sel kosong / "-" dari spreadsheet berarti tidak ada tautan.
            'foto_laporan_url' => ['nullable', 'url:http,https', 'max:2048'],
            'status_bima' => ['nullable', 'string', 'max:30'],
            'tanggal' => ['nullable', 'date'],
            'status_date' => ['nullable', 'date'],
            'engineer_memo' => ['nullable', 'string', 'max:2000'],
            'durasi_tti' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'wonum.required' => 'WONUM wajib diisi.',
            'wonum.unique' => 'WONUM ini sudah tercatat sebagai order.',
            'customer_name.required' => 'Nama pelanggan wajib diisi.',
            'lat_odp.between' => 'Latitude ODP harus antara -90 dan 90.',
            'lng_odp.between' => 'Longitude ODP harus antara -180 dan 180.',
            'hd.in' => 'Jenis HD harus PSB, ASSURANCE, LOGIC, atau DAMAN.',
            'foto_laporan_url.url' => 'Tautan foto laporan harus alamat http/https yang sah.',
        ];
    }

    /** Spreadsheet memakai "-" untuk sel kosong; ubah ke null sebelum divalidasi. */
    protected function prepareForValidation(): void
    {
        $bersih = [];

        foreach (['hd', 'foto_laporan_url'] as $kolom) {
            $nilai = trim((string) $this->input($kolom, ''));
            $bersih[$kolom] = $nilai === '' || $nilai === '-' ? null : $nilai;
        }

        $this->merge($bersih);
    }

    /** Teknisi offline tidak boleh menerima order baru. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $id = $this->input('technician_id');
                if (! $id) {
                    return;
                }

                $technician = Technician::find($id);
                if ($technician && $technician->status === 'offline') {
                    $validator->errors()->add(
                        'technician_id',
                        "Teknisi {$technician->nama} sedang offline, pilih teknisi lain.",
                    );
                }
            },
        ];
    }
}
