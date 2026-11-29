<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('full_name') && ($this->filled('first_name') || $this->filled('last_name'))) {
            $firstName = $this->input('first_name');
            $lastName = $this->input('last_name');

            // Leave malformed values for the string validation rules to reject.
            if (($firstName !== null && ! is_string($firstName))
                || ($lastName !== null && ! is_string($lastName))) {
                return;
            }

            $this->merge([
                'full_name' => trim(($firstName ?? '').' '.($lastName ?? '')),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:5000'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
