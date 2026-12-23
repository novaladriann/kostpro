<?php

namespace App\Http\Requests\Pembayaran;

use Illuminate\Validation\Rule;

class StorePembayaranRequest extends PembayaranFormRequest
{
    public function rules(): array
    {
        return [
            'id_penghunian' => ['required', 'integer', 'min:1', 'exists:penghunian,id_penghunian'],
            'jenis_pembayaran' => ['required', 'string', Rule::in(['dp', 'cicilan', 'pelunasan'])],
            'tanggal_bayar' => ['sometimes', 'nullable', 'date'],
            'jumlah' => ['required', 'numeric', 'gt:0'],
            'metode_pembayaran' => ['required', 'string', 'max:30'],
            'bukti_pembayaran' => ['sometimes', 'nullable', 'string', 'max:255'],
            'tenggat_pelunasan' => ['sometimes', 'nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_penghunian.required' => 'ID penghunian wajib diisi.',
            'id_penghunian.exists' => 'Data penghunian tidak ditemukan.',
            'jenis_pembayaran.required' => 'Jenis pembayaran wajib diisi.',
            'jenis_pembayaran.in' => 'Jenis pembayaran hanya dp, cicilan, atau pelunasan.',
            'jumlah.required' => 'Jumlah pembayaran wajib diisi.',
            'jumlah.numeric' => 'Jumlah pembayaran harus berupa angka.',
            'jumlah.gt' => 'Jumlah pembayaran harus lebih besar dari nol.',
            'metode_pembayaran.required' => 'Metode pembayaran wajib diisi.',
        ];
    }
}
