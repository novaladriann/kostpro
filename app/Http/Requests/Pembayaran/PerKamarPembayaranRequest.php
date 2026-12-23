<?php

namespace App\Http\Requests\Pembayaran;

use Illuminate\Validation\Rule;

class PerKamarPembayaranRequest extends PembayaranFormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'status_tagihan' => [
                'sometimes',
                'nullable',
                Rule::in(['belum_bayar', 'belum_lunas', 'sudah_lunas', 'terlambat']),
            ],
            'skema_sewa' => ['sometimes', 'required', Rule::in(['bulanan', 'tahunan'])],
            'lantai' => ['sometimes', 'required', Rule::in(['1', '2'])],
        ];
    }
}
