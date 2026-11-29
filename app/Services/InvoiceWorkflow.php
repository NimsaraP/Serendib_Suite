<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\User;
use App\Support\DecimalAmount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvoiceWorkflow
{
    public function create(User $user, Booking $booking, ?string $notes): Invoice
    {
        return DB::transaction(function () use ($user, $booking, $notes) {
            // Serialize all invoice creation attempts for this booking.
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            Gate::forUser($user)->authorize('create', [Invoice::class, $booking]);
            if (! $booking->canBeInvoiced()) {
                throw ValidationException::withMessages(['booking' => 'Only accepted bookings with upcoming or completed events can be invoiced.']);
            }
            if ($booking->invoice()->exists()) {
                throw ValidationException::withMessages(['booking' => 'This booking already has an invoice.']);
            }

            return $booking->invoice()->create([
                'client_id' => $booking->client_id,
                'invoice_number' => 'INV-'.Str::ulid(),
                'issue_date' => today()->toDateString(),
                'due_date' => $booking->event_date->toDateString(),
                'total_amount' => $booking->package_price,
                'amount_paid' => '0.00',
                'notes' => $notes,
            ]);
        }, 3);
    }

    public function recordPayment(User $user, Invoice $invoice, string $amount): void
    {
        DB::transaction(function () use ($user, $invoice, $amount) {
            // Compare with the latest stored total, never a stale form/model.
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            Gate::forUser($user)->authorize('updatePayment', $invoice);
            $paid = DecimalAmount::cents($amount);
            $previous = DecimalAmount::cents($invoice->amount_paid);
            $total = DecimalAmount::cents($invoice->total_amount);
            if ($paid < $previous || $paid > $total) {
                throw ValidationException::withMessages(['amount_paid' => 'The cumulative amount must be at least the recorded amount and cannot exceed the invoice total.']);
            }

            // The model derives payment_status; equal amounts are safe retries.
            $invoice->update(['amount_paid' => DecimalAmount::format($paid)]);
        }, 3);
    }
}
