<?php

namespace App\Http\Requests\Komplain;

use App\Models\Komplain;
use Illuminate\Validation\Rule;

class StoreKomplainRequest extends KomplainFormRequest
{
    public function rules(): array
    {
        return [
            'id_kamar' => ['required', 'integer', 'exists:kamar,id_kamar'],
            'id_penghuni' => ['sometimes', 'nullable', 'integer', 'exists:penghuni,id_penghuni'],
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', Rule::in(Komplain::KATEGORI_LIST)],
            'deskripsi' => ['required', 'string'],
            'prioritas' => ['sometimes', 'nullable', 'string', Rule::in(Komplain::PRIORITAS_LIST)],
            'tanggal_lapor' => ['sometimes', 'nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_kamar.required' => 'Kamar wajib dipilih.',
            'id_kamar.integer' => 'ID kamar harus berupa angka.',
            'id_kamar.exists' => 'Data kamar tidak ditemukan.',
            'id_penghuni.integer' => 'ID penghuni harus berupa angka.',
            'id_penghuni.exists' => 'Data penghuni tidak ditemukan.',
            'judul.required' => 'Judul komplain wajib diisi.',
            'judul.max' => 'Judul komplain maksimal 150 karakter.',
            'kategori.required' => 'Kategori komplain wajib dipilih.',
            'kategori.in' => 'Kategori harus salah satu dari: fasilitas, listrik, air, kebersihan, keamanan, lainnya.',
            'deskripsi.required' => 'Deskripsi komplain wajib diisi.',
            'prioritas.in' => 'Prioritas harus salah satu dari: rendah, sedang, tinggi.',
            'tanggal_lapor.date' => 'Format tanggal lapor tidak valid.',
        ];
    }
}
