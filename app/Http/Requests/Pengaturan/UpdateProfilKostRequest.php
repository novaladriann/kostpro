<?php

namespace App\Http\Requests\Pengaturan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfilKostRequest extends FormRequest
{
    protected $errorBag = 'profilKost';

    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role === 'pemilik';
    }

    public function rules(): array
    {
        return [
            'nama_kost' => ['required', 'string', 'max:100'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'fasilitas' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_kost.required' => 'Nama kost wajib diisi.',
            'nama_kost.string' => 'Nama kost harus berupa teks.',
            'nama_kost.max' => 'Nama kost maksimal 100 karakter.',
            'alamat.max' => 'Alamat kost maksimal 500 karakter.',
            'deskripsi.max' => 'Deskripsi kost maksimal 1000 karakter.',
            'fasilitas.max' => 'Daftar fasilitas maksimal 1000 karakter.',
        ];
    }
}
