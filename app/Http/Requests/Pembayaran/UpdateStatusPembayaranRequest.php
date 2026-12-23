<?php

namespace App\Http\Requests\Pembayaran;

use Illuminate\Validation\Rule;

class UpdateStatusPembayaranRequest extends PembayaranFormRequest
{
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in(['menunggu_verifikasi', 'terverifikasi', 'ditolak']),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status pembayaran wajib diisi.',
            'status.in' => 'Status hanya boleh menunggu_verifikasi, terverifikasi, atau ditolak.',
        ];
    }
}
