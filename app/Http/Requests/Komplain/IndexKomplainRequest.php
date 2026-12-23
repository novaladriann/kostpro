<?php

namespace App\Http\Requests\Komplain;

use App\Models\Komplain;
use Illuminate\Validation\Rule;

class IndexKomplainRequest extends KomplainFormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'nullable', Rule::in(Komplain::STATUS_LIST)],
            'prioritas' => ['sometimes', 'nullable', Rule::in(Komplain::PRIORITAS_LIST)],
            'kategori' => ['sometimes', 'nullable', Rule::in(Komplain::KATEGORI_LIST)],
            'id_kamar' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'search' => ['sometimes', 'nullable', 'string', 'max:150'],
            'q' => ['sometimes', 'nullable', 'string', 'max:150'],
            'page' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Filter status harus salah satu dari: baru, diproses, selesai, ditolak.',
            'prioritas.in' => 'Filter prioritas harus salah satu dari: rendah, sedang, tinggi.',
            'kategori.in' => 'Filter kategori tidak valid.',
            'id_kamar.integer' => 'ID kamar harus berupa angka.',
            'id_kamar.min' => 'ID kamar minimal bernilai 1.',
            'search.max' => 'Kata kunci pencarian maksimal 150 karakter.',
            'q.max' => 'Kata kunci pencarian maksimal 150 karakter.',
            'page.integer' => 'Nomor halaman harus berupa angka.',
            'page.min' => 'Nomor halaman minimal bernilai 1.',
        ];
    }
}
