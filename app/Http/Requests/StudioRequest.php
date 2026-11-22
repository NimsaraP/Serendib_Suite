<?php

namespace App\Http\Requests;

use App\Models\Studio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StudioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('studio')
            ? Gate::allows('update', $this->route('studio'))
            : Gate::allows('create', Studio::class);
    }

    public function rules(): array
    {
        return [
            'studio_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'location' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:20'],
        ];
    }
}
