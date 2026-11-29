<?php

namespace App\Http\Requests;

use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('browse', Package::class);
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:100'],
            'studio_id' => ['nullable', 'integer', 'min:1'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', Rule::when($this->filled('min_price'), 'gte:min_price')],
            'max_duration' => ['nullable', 'numeric', 'min:0.1', 'max:999.9'],
            'sort' => ['nullable', Rule::in(['name', 'price_asc', 'price_desc', 'duration'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
