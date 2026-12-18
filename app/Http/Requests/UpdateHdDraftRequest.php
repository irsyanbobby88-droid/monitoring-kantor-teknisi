<?php

namespace App\Http\Requests;

use App\Models\HdTicket;
use App\Support\HdSkema;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Memperbarui isian data tiket HD yang masih berstatus draf. */
class UpdateHdDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tiket = $this->route('hd_ticket');
        $aturanData = $tiket instanceof HdTicket ? HdSkema::aturanData($tiket->hd) : [];
        // SC ORDER tetap mengikuti detail order, bukan isian teknisi.
        unset($aturanData['data.scOrder']);

        return [
            'data' => ['required', 'array'],
            ...$aturanData,
        ];
    }

    public function messages(): array
    {
        return [
            'data.*.required' => 'Isian wajib HD belum lengkap.',
        ];
    }

    /** Hanya draf yang isian datanya boleh diubah. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $tiket = $this->route('hd_ticket');
                if (! $tiket instanceof HdTicket) {
                    return;
                }

                if ($tiket->status !== 'draft') {
                    $validator->errors()->add('data', 'Isian hanya bisa diubah selama tiket masih draf.');
                }
            },
        ];
    }
}
