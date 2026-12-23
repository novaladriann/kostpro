<?php

namespace App\Http\Requests\Pembayaran;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class PembayaranFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Validasi request gagal.',
            'error' => [
                'code' => 422,
                'message' => 'Validasi request gagal.',
                'status' => 'VALIDATION_ERROR',
                'details' => $validator->errors()->toArray(),
            ],
        ], 422));
    }
}
