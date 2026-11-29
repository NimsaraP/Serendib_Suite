<?php

namespace App\Http\Requests;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Booking::class);
    }

    public function rules(): array
    {
        $rules = [
            'event_date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'event_location' => ['required', 'string', 'max:255'],
            'special_requirements' => ['nullable', 'string', 'max:10000'],
        ];
        foreach (['client_id', 'photographer_id', 'studio_id', 'package_id', 'package_price', 'price', 'booking_date', 'booking_status', 'event_status'] as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }
}
