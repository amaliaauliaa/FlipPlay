<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            // role opsional, default "user"
            'role' => ['sometimes', Rule::in(User::ROLES)],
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
            'role.in' => 'The role must be either user or creator',
        ];
    }
}
