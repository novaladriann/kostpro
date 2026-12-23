<?php

namespace App\Http\Requests\Penghunian;

use Illuminate\Foundation\Http\FormRequest;

class UbahTenggatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tenggat_pelunasan' => ['required', 'date'],
        ];
    }
}
