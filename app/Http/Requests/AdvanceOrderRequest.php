<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Memajukan order satu tahap: diterima → berangkat → pengerjaan → selesai. */
class AdvanceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'step' => ['required', Rule::in(['diterima', 'berangkat', 'pengerjaan', 'selesai'])],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'step.required' => 'Tahap yang dituju wajib dipilih.',
            'step.in' => 'Tahap tujuan tidak dikenal.',
        ];
    }

    /**
     * Tahap tidak boleh dilompati dan order tanpa teknisi belum boleh diterima.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $order = $this->route('order');
                if (! $order instanceof Order) {
                    return;
                }

                if ($order->sudahTuntas()) {
                    $validator->errors()->add('step', 'Order ini sudah selesai atau dibatalkan.');

                    return;
                }

                $berikut = $order->tahapBerikut();
                if ($this->input('step') !== $berikut) {
                    $validator->errors()->add(
                        'step',
                        'Tahap harus berurutan; langkah berikutnya adalah '.($berikut ?? 'tidak ada').'.',
                    );
                }

                if ($this->input('step') === 'diterima' && $order->technician_id === null) {
                    $validator->errors()->add(
                        'step',
                        'Tentukan teknisi terlebih dahulu sebelum order diterima.',
                    );
                }
            },
        ];
    }
}
