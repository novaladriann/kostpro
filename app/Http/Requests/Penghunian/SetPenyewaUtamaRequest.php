<?php

namespace App\Http\Requests\Penghunian;

use Illuminate\Foundation\Http\FormRequest;

class SetPenyewaUtamaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_kamar' => ['required', 'integer'],
        ];
    }
}
