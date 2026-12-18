<?php

namespace App\Http\Requests;

use App\Models\HdTicket;
use App\Support\HdSkema;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Mengunggah satu langkah bukti. Urutan bukti wajib diikuti: langkah berikutnya
 * baru bisa diunggah setelah langkah sebelumnya lengkap.
 */
class UploadHdEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tiket = $this->route('hd_ticket');
        $hd = $tiket instanceof HdTicket ? $tiket->hd : null;

        return [
            // Bukti yang belum sah boleh diunggah ulang: barisnya diganti, bukan
            // ditolak, supaya teknisi bisa memperbaiki foto yang salah.
            'jenis' => [
                'required', 'string',
                Rule::in($hd ? HdSkema::idBukti($hd) : []),
            ],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'akurasi' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'sumber_gps' => ['nullable', Rule::in(['exif', 'device', 'manual'])],
            'diambil_at' => ['nullable', 'date'],
            'nama_file' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto.image' => 'Berkas bukti harus berupa gambar.',
            'foto.max' => 'Ukuran foto maksimal 8 MB.',
            'lat.between' => 'Latitude harus antara -90 dan 90.',
            'lng.between' => 'Longitude harus antara -180 dan 180.',
        ];
    }

    /** Syarat isi bukti, urutan langkah, dan status tiket. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $tiket = $this->route('hd_ticket');
                if (! $tiket instanceof HdTicket) {
                    return;
                }

                if (! in_array($tiket->status, ['draft', 'terkirim'], true)) {
                    $validator->errors()->add('jenis', 'Bukti hanya bisa diunggah pada tiket draft atau terkirim.');

                    return;
                }

                $jenis = (string) $this->input('jenis');
                $sifat = HdSkema::jenisBukti($tiket->hd, $jenis);
                if ($sifat === null) {
                    return;
                }

                if ($sifat === 'lokasi' && ($this->input('lat') === null || $this->input('lng') === null)) {
                    $validator->errors()->add('lat', 'Bukti lokasi wajib menyertakan titik GPS.');
                }

                if ($sifat === 'foto' && ! $this->hasFile('foto')) {
                    $validator->errors()->add('foto', 'Bukti ini wajib berupa foto.');
                }

                // Langkah sebelumnya harus sudah lengkap sebelum langkah ini.
                $urutan = HdSkema::idBukti($tiket->hd);
                $posisi = array_search($jenis, $urutan, true);
                $sebelumnya = array_slice($urutan, 0, $posisi === false ? 0 : $posisi);

                $lengkap = $tiket->evidences()
                    ->whereIn('jenis', $sebelumnya)
                    ->get()
                    ->filter->lengkap()
                    ->pluck('jenis')
                    ->all();

                $kurang = array_values(array_diff($sebelumnya, $lengkap));
                if ($kurang !== []) {
                    $validator->errors()->add(
                        'jenis',
                        'Unggah bukti berurutan. Lengkapi dulu: '.implode(', ', $kurang).'.',
                    );
                }
            },
        ];
    }
}
