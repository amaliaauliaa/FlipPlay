<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dipakai untuk POST (store) dan PATCH (update).
 * POST  -> semua field wajib
 * PATCH -> field hanya divalidasi kalau dikirim (sometimes)
 */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'name' => [$presence, 'string', 'max:255'],
            // saat PATCH, abaikan email milik user itu sendiri
            'email' => [$presence, 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'password' => [$presence, 'string', 'min:8'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'The name must be filled in',
            'email.required' => 'The email must be filled in',
            'email.email' => 'The email format is not valid',
            'email.unique' => 'This email is already registered',
            'password.required' => 'The password must be filled in',
            'password.min' => 'The password must be at least 8 characters',
        ];
    }
}
