<?php

namespace App\Http\Requests\PortalPenghuni;

use App\Models\Komplain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreKomplainPenghuniRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', Rule::in(Komplain::KATEGORI_LIST)],
            'prioritas' => ['required', 'string', Rule::in(Komplain::PRIORITAS_LIST)],
            'deskripsi' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul laporan wajib diisi.',
            'judul.max' => 'Judul laporan maksimal 150 karakter.',
            'kategori.required' => 'Kategori laporan wajib dipilih.',
            'kategori.in' => 'Kategori laporan tidak valid.',
            'prioritas.required' => 'Prioritas laporan wajib dipilih.',
            'prioritas.in' => 'Prioritas harus rendah, sedang, atau tinggi.',
            'deskripsi.required' => 'Deskripsi kerusakan wajib diisi.',
        ];
    }
}
