<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isClient() ?? false;
    }

    public function rules(): array
    {
        $emailChanges = is_string($this->input('email')) && $this->input('email') !== $this->user()->email;
        $rules = [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:5000'],
            'current_password' => ['bail', Rule::requiredIf($emailChanges), 'nullable', 'string', 'current_password:web'],
        ];
        foreach (['id', 'user_id', 'client_id', 'photographer_id', 'role', 'password', 'password_confirmation', 'remember_token', 'email_verified_at', 'created_at', 'updated_at'] as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }
}
