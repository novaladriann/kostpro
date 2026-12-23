<?php

namespace App\Http\Requests\Pembayaran;

use Illuminate\Validation\Rule;

class RiwayatPembayaranRequest extends PembayaranFormRequest
{
    public function rules(): array
    {
        return [
            'periode' => [
                'sometimes',
                'required',
                Rule::in([
                    'bulan_ini',
                    'bulan_lalu',
                    '6_bulan_lalu',
                    'tahun_ini',
                    'tahun_lalu',
                    '2_tahun_lalu',
                ]),
            ],
            'skema_sewa' => ['sometimes', 'required', Rule::in(['bulanan', 'tahunan'])],
            'lantai' => ['sometimes', 'required', Rule::in(['1', '2'])],
        ];
    }
}
