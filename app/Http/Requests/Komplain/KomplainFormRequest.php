<?php

namespace App\Http\Requests\Komplain;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class KomplainFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Data komplain tidak valid.',
            'error' => [
                'code' => 422,
                'message' => 'Data komplain tidak valid.',
                'status' => 'VALIDATION_ERROR',
                'details' => $validator->errors()->toArray(),
            ],
        ], 422));
    }
}
