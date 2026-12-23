<?php

namespace App\Http\Requests\Penghuni;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ResetPasswordPenghuniRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('password') && $this->input('password') === '') {
            $this->merge(['password' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'password' => ['nullable', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.string' => 'Kata sandi harus berupa teks.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $message = $validator->errors()->first() ?: 'Data reset kata sandi tidak valid.';

        throw new HttpResponseException(response()->json([
            'message' => $message,
            'error' => [
                'code' => 422,
                'message' => $message,
                'status' => 'VALIDATION_ERROR',
                'details' => $validator->errors()->toArray(),
            ],
        ], 422));
    }
}
