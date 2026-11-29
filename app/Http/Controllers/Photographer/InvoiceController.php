<?php

namespace App\Http\Controllers\Photographer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoicePaymentRequest;
use App\Models\Booking;
use App\Models\Invoice;
use App\Services\InvoiceWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function create(Booking $booking): View|RedirectResponse
    {
        Gate::authorize('create', [Invoice::class, $booking]);
        abort_unless($booking->canBeInvoiced(), 422, 'This booking is not eligible for an invoice.');
        if ($invoice = $booking->invoice) {
            return to_route('photographer.invoices.show', $invoice);
        }

        $booking->load('client:id,full_name,email,phone,address', 'studio', 'photographer:id,full_name', 'package');

        return view('invoices.create', compact('booking'));
    }

    public function store(StoreInvoiceRequest $request, Booking $booking, InvoiceWorkflow $workflow): RedirectResponse
    {
        $invoice = $workflow->create($request->user(), $booking, $request->validated('notes'));

        return to_route('photographer.invoices.show', $invoice)->with('status', 'Invoice created.');
    }

    public function payment(UpdateInvoicePaymentRequest $request, Invoice $invoice, InvoiceWorkflow $workflow): RedirectResponse
    {
        $workflow->recordPayment($request->user(), $invoice, (string) $request->validated('amount_paid'));

        return to_route('photographer.invoices.show', $invoice)->with('status', 'Cumulative payment updated.');
    }
}
