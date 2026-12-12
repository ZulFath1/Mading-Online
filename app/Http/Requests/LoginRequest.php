<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email',
                'regex:/@(mhs\.)?ulm\.ac\.id$/i',
            ],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.regex' => 'Hanya email berdomain kampus (@ulm.ac.id atau @mhs.ulm.ac.id) yang diizinkan (RB-01).',
        ];
    }
}
