<?php

namespace App\Http\Requests\Penghuni;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreAkunPenghuniRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->has('email') && is_string($this->input('email'))) {
            $payload['email'] = strtolower(trim($this->input('email')));
        }

        if ($this->has('password') && $this->input('password') === '') {
            $payload['password'] = null;
        }

        if (!empty($payload)) {
            $this->merge($payload);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:100', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'password.string' => 'Kata sandi harus berupa teks.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $message = $validator->errors()->first() ?: 'Data akun penghuni tidak valid.';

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
