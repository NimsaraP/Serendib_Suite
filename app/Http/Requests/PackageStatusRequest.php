<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class PackageStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('package'));
    }

    public function rules(): array
    {
        return ['is_active' => ['required', 'boolean']];
    }
}
