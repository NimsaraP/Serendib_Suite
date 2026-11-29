<?php

namespace App\Http\Requests;

use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', [Invoice::class, $this->route('booking')]);
    }

    public function rules(): array
    {
        $rules = ['notes' => ['nullable', 'string', 'max:10000']];
        foreach (['booking_id', 'client_id', 'photographer_id', 'invoice_number', 'issue_date', 'due_date', 'total_amount', 'amount_paid', 'payment_status'] as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }
}
