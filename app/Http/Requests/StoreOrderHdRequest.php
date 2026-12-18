<?php

namespace App\Http\Requests;

use App\Models\Order;
use App\Support\HdSkema;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Pengajuan HD dari dalam pengerjaan order teknisi. Hanya tiga jenis HD yang
 * bisa diminta dari lapangan (PSB, LOGIC, DAMAN); SC ORDER diambil dari order.
 */
class StoreOrderHdRequest extends FormRequest
{
    public const JENIS = ['PSB', 'LOGIC', 'DAMAN'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $hd = (string) $this->input('hd');
        $aturanData = in_array($hd, self::JENIS, true) ? HdSkema::aturanData($hd) : [];
        // SC ORDER tidak diisi teknisi; nilainya diambil dari order di controller.
        unset($aturanData['data.scOrder']);

        return [
            'hd' => ['required', Rule::in(self::JENIS)],
            'data' => ['required', 'array'],
            ...$aturanData,
        ];
    }

    public function messages(): array
    {
        return [
            'hd.required' => 'Pilih jenis HD yang diminta.',
            'hd.in' => 'Hanya PSB, LOGIC, atau DAMAN yang bisa diajukan dari order.',
            'data.*.required' => 'Isian wajib HD belum lengkap.',
        ];
    }

    /** Order harus sudah masuk tahap pengerjaan sebelum HD diajukan. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $order = $this->route('order');
                if (! $order instanceof Order) {
                    return;
                }

                if ($order->tahap !== 'pengerjaan') {
                    $validator->errors()->add(
                        'hd',
                        'HD hanya bisa diajukan saat order berada di tahap pengerjaan.',
                    );
                }

                if (trim((string) $order->sc_order) === '') {
                    $validator->errors()->add(
                        'hd',
                        'Order ini belum punya SC ORDER, jadi belum bisa ditautkan ke tiket HD.',
                    );
                }
            },
        ];
    }
}
