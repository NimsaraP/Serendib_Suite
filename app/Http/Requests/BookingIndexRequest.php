<?php

namespace App\Http\Requests;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BookingIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('viewAny', Booking::class);
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'accepted', 'rejected', 'cancelled'])],
            'event_status' => ['nullable', Rule::in(['upcoming', 'completed', 'cancelled'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
