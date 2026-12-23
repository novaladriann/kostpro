<?php

namespace App\Http\Requests\Penghunian;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HitungPenghunianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'skema_sewa' => ['required', Rule::in(['bulanan', 'tahunan'])],
        ];
    }

    public function messages(): array
    {
        return [
            'skema_sewa.required' => 'Pilih skema sewa terlebih dahulu.',
            'skema_sewa.in' => 'Skema sewa harus bulanan atau tahunan.',
        ];
    }
}
