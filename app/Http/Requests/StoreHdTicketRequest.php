<?php

namespace App\Http\Requests;

use App\Models\HdTicket;
use App\Models\Order;
use App\Support\HdSkema;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Menyimpan tiket HD. `kirim=true` hanya lolos bila isian wajib lengkap dan
 * seluruh bukti sudah terkumpul, sehingga teknisi tidak bisa mengirim data
 * setengah jadi ke HD.
 */
class StoreHdTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $hd = (string) $this->input('hd', 'assurance');
        $aturanData = in_array($hd, HdSkema::HD, true) ? HdSkema::aturanData($hd) : [];

        return [
            'hd' => ['required', Rule::in(HdSkema::HD)],
            'sc_order' => ['required', 'string', 'max:60'],
            'technician_id' => ['nullable', 'integer', 'exists:technicians,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'kirim' => ['boolean'],
            'data' => ['required', 'array'],
            ...$aturanData,
        ];
    }

    public function messages(): array
    {
        return [
            'hd.required' => 'Jenis HD wajib dipilih.',
            'hd.in' => 'Jenis HD tidak dikenal.',
            'sc_order.required' => 'SC ORDER wajib diisi untuk menautkan tiket ke order.',
            'data.*.required' => 'Isian wajib tiket belum lengkap.',
        ];
    }

    /** Kelengkapan bukti dan kecocokan SC ORDER dengan order yang ditautkan. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $hd = (string) $this->input('hd');
                if (! in_array($hd, HdSkema::HD, true)) {
                    return;
                }

                $tiket = $this->route('hd_ticket');
                $tiket = $tiket instanceof HdTicket ? $tiket : null;
                $data = (array) $this->input('data', []);

                $kurangField = array_filter(
                    HdSkema::fieldWajib($hd),
                    fn (string $kunci) => trim((string) ($data[$kunci] ?? '')) === '',
                );
                foreach ($kurangField as $kunci) {
                    $validator->errors()->add("data.{$kunci}", 'Isian ini wajib diisi.');
                }

                // Order yang ditunjuk harus memakai SC ORDER yang sama.
                $orderId = $this->input('order_id');
                if ($orderId) {
                    $order = Order::find($orderId);
                    if ($order && strcasecmp(trim($order->sc_order ?? ''), trim((string) ($data['scOrder'] ?? ''))) !== 0) {
                        $validator->errors()->add(
                            'order_id',
                            'Order yang ditautkan memakai SC ORDER berbeda dengan isian tiket.',
                        );
                    }
                }

                if (! $this->boolean('kirim')) {
                    return;
                }

                // Bukti yang sudah tersimpan di draf digabung dengan bukti yang
                // ikut dikirim pada permintaan ini.
                $terkumpul = $tiket
                    ? $tiket->evidences()->get()->filter->lengkap()->pluck('jenis')->all()
                    : [];

                foreach ((array) $this->input('bukti', []) as $bukti) {
                    $jenis = is_array($bukti) ? ($bukti['jenis'] ?? null) : null;
                    if (is_string($jenis) && HdSkema::jenisBukti($hd, $jenis) !== null) {
                        $terkumpul[] = $jenis;
                    }
                }

                $kurang = HdSkema::buktiKurang($hd, $terkumpul);
                if ($kurang !== []) {
                    $validator->errors()->add(
                        'bukti',
                        'Bukti belum lengkap: '.implode(', ', $kurang).'. Lengkapi sebelum mengirim ke HD.',
                    );
                }
            },
        ];
    }
}
