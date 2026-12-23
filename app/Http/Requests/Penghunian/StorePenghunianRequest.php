<?php

namespace App\Http\Requests\Penghunian;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StorePenghunianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_kamar' => ['required', 'integer', 'exists:kamar,id_kamar'],
            'id_penghuni' => ['required', 'integer', 'exists:penghuni,id_penghuni'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Data yang dikirim tidak valid.',
            'error' => [
                'code' => 'VALIDATION_ERROR',
                'details' => $validator->errors(),
            ],
        ], 422));
    }
}
