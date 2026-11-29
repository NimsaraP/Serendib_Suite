<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateInvoicePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('updatePayment', $this->route('invoice'));
    }

    public function rules(): array
    {
        $rules = ['amount_paid' => ['required', 'numeric', 'decimal:0,2', 'regex:/^\d+(?:\.\d{1,2})?$/D', 'min:0', 'max:99999999.99']];
        foreach (['booking_id', 'client_id', 'photographer_id', 'invoice_number', 'issue_date', 'due_date', 'total_amount', 'payment_status', 'notes'] as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }
}
