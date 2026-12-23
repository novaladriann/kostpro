<?php

namespace App\Http\Requests\Komplain;

use App\Models\Komplain;
use Illuminate\Validation\Rule;

class UpdateStatusKomplainRequest extends KomplainFormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(Komplain::STATUS_LIST)],
            'catatan_penanganan' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status komplain wajib dipilih.',
            'status.in' => 'Status harus salah satu dari: baru, diproses, selesai, ditolak.',
        ];
    }
}
