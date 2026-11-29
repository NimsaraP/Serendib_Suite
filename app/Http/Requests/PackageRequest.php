<?php

namespace App\Http\Requests;

use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('package')
            ? Gate::allows('update', $this->route('package'))
            : Gate::allows('create', Package::class);
    }

    protected function prepareForValidation(): void
    {
        // The HTML form accepts one item per line; array input also works.
        if ($this->has('items_text') && (is_string($this->input('items_text')) || $this->input('items_text') === null)) {
            $lines = preg_split('/\R/u', $this->input('items_text') ?? '') ?: [];
            $this->merge(['items' => array_values(array_filter(
                array_map('trim', $lines), fn (string $item) => $item !== '',
            ))]);
        }
    }

    public function rules(): array
    {
        return [
            'package_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'studio_id' => ['required', 'integer', Rule::exists('studios', 'id')->where('photographer_id', $this->user()->id)],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'duration_hours' => ['required', 'numeric', 'decimal:0,1', 'min:0.1', 'max:999.9'],
            'is_active' => ['required', 'boolean'],
            'items_text' => ['sometimes', 'nullable', 'string', 'max:13000'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'items.*' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
        ];
    }
}
