<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BookingTransitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows($this->routeIs('client.*') ? 'cancel' : 'manage', $this->route('booking'));
    }

    public function rules(): array
    {
        return [
            'action' => $this->routeIs('client.*') ? ['prohibited'] : ['required', Rule::in(['accept', 'reject', 'complete'])],
            'booking_status' => ['prohibited'], 'event_status' => ['prohibited'],
            'client_id' => ['prohibited'], 'photographer_id' => ['prohibited'],
            'studio_id' => ['prohibited'], 'package_id' => ['prohibited'], 'package_price' => ['prohibited'],
        ];
    }
}
