<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Membatalkan order yang sedang dikerjakan; alasan wajib agar terlacak. */
class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min' => 'Alasan pembatalan terlalu singkat.',
        ];
    }
}
