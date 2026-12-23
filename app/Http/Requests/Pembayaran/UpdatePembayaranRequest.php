<?php

namespace App\Http\Requests\Pembayaran;

class UpdatePembayaranRequest extends PembayaranFormRequest
{
    public function rules(): array
    {
        return [
            'tanggal_bayar' => ['sometimes', 'nullable', 'date'],
            'jumlah' => ['sometimes', 'numeric', 'gt:0'],
            'metode_pembayaran' => ['sometimes', 'string', 'max:30'],
            'bukti_pembayaran' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'jumlah.gt' => 'Jumlah pembayaran harus lebih besar dari nol.',
        ];
    }
}
