<x-dashboard-shell title="Invoice Details">
    <div class="page-actions print-hide"><div class="action-row"><a class="btn btn-secondary" href="{{ route($portal.'.invoices.index') }}">All invoices</a><a class="underline" href="{{ route($portal.'.bookings.show', $invoice->booking) }}">Booking #{{ $invoice->booking_id }}</a></div><button class="btn btn-secondary" type="button" data-print-invoice>Print invoice</button></div>
    <section class="panel invoice-paper">
        <header class="invoice-heading"><div><p class="eyebrow">Invoice number</p><h2>{{ $invoice->invoice_number }}</h2><p class="muted mt-3">Booking #{{ $invoice->booking_id }}</p></div><div class="invoice-amount"><h2 class="mb-3">Invoice summary</h2><x-ui.status :value="$invoice->payment_status" /><p class="eyebrow mt-4">Invoice total</p><p class="price">LKR {{ $invoice->total_amount }}</p></div></header>
        <div class="panel-body">
            <x-invoice-parties :booking="$invoice->booking" :client="$invoice->client" />
            <div class="detail-section"><h2 class="mb-6">Invoice information</h2><dl class="detail-grid">
                <div><dt>Package</dt><dd>{{ $invoice->booking->package->package_name }}</dd></div>
                <div><dt>Event date</dt><dd>{{ $invoice->booking->event_date->format('d M Y') }}</dd></div>
                <div><dt>Issue date</dt><dd>{{ $invoice->issue_date->format('d M Y') }}</dd></div>
                <div><dt>Due date</dt><dd>{{ $invoice->due_date->format('d M Y') }}</dd></div>
            </dl></div>
            <div class="detail-section"><dl class="detail-grid"><div><dt>Invoice total</dt><dd>LKR {{ $invoice->total_amount }}</dd></div><div><dt>Cumulative amount paid</dt><dd>LKR {{ $invoice->amount_paid }}</dd></div><div class="wide"><dt>Notes</dt><dd class="whitespace-pre-line">{{ $invoice->notes ?: 'None provided.' }}</dd></div></dl></div>
            <div class="invoice-total"><span>Balance due</span><strong>LKR {{ $invoice->balance_due }}</strong></div>
            @if ($invoice->due_date->lessThan($invoice->issue_date))<p class="field-help mt-4">This invoice was issued after the event date. Its due date follows the recorded event date.</p>@endif
        </div>
        <footer class="table-footer">{{ $portal === 'client' ? 'Read-only invoice. Payment amounts are recorded by your photographer.' : 'Manual payment record. No online payment is collected.' }}</footer>
    </section>
    @if ($portal === 'photographer' && $invoice->amount_paid !== $invoice->total_amount)
        <x-ui.panel title="Record cumulative payment" class="mt-6">
            <p id="payment-help" class="muted mb-5">Enter the total received to date, including earlier payments. The recorded amount can only increase and cannot exceed the invoice total.</p>
            <form method="POST" action="{{ route('photographer.invoices.payment', $invoice) }}" class="stack">
                @csrf @method('PATCH')
                <x-form-field name="amount_paid" label="Total amount received to date (LKR)" type="number" :value="$invoice->amount_paid" :min="$invoice->amount_paid" :max="$invoice->total_amount" step="0.01" required aria-describedby="payment-help" />
                <div><button class="btn btn-primary" type="submit">Save cumulative payment</button></div>
            </form>
        </x-ui.panel>
    @endif
</x-dashboard-shell>
