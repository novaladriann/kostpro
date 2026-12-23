<?php

namespace App\Http\Requests\Pembayaran;

class IndexPembayaranRequest extends PembayaranFormRequest
{
    public function rules(): array
    {
        return [
            'jenis_pembayaran' => ['sometimes', 'nullable'],
            'status' => ['sometimes', 'nullable'],
            'metode_pembayaran' => ['sometimes', 'nullable'],
            'q' => ['sometimes', 'nullable', 'string'],
            'search' => ['sometimes', 'nullable', 'string'],
            'tanggal_mulai' => ['sometimes', 'nullable', 'date'],
            'tanggal_selesai' => ['sometimes', 'nullable', 'date'],
            'per_page' => ['sometimes', 'nullable'],
            'page' => ['sometimes', 'nullable', 'integer'],
            'tampilkan_semua' => ['sometimes', 'nullable'],
        ];
    }
}
