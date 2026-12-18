<?php

namespace App\Http\Requests;

use App\Models\HdTicket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Mengirim draf tiket ke HD; ditolak bila isian wajib atau bukti belum lengkap. */
class SubmitHdTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $tiket = $this->route('hd_ticket');
                if (! $tiket instanceof HdTicket) {
                    return;
                }

                if ($tiket->status !== 'draft') {
                    $validator->errors()->add('tiket', 'Tiket ini sudah dikirim sebelumnya.');
                }

                $fieldKurang = $tiket->fieldKurang();
                if ($fieldKurang !== []) {
                    $validator->errors()->add(
                        'tiket',
                        'Isian wajib belum lengkap: '.implode(', ', $fieldKurang).'.',
                    );
                }

                $buktiKurang = $tiket->fresh()->buktiKurang();
                if ($buktiKurang !== []) {
                    $validator->errors()->add(
                        'bukti',
                        'Bukti belum lengkap ('.count($buktiKurang).' langkah): '
                        .implode(', ', $buktiKurang).'.',
                    );
                }
            },
        ];
    }
}
