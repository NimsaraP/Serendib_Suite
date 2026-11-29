<x-dashboard-shell :title="'Create Invoice for Booking #'.$booking->id" description="Review the booking details before issuing its invoice.">
    <div class="page-actions"><a class="btn btn-secondary" href="{{ route('photographer.bookings.show', $booking) }}">Back to booking</a></div>
    <x-ui.panel title="Invoice Information" description="The invoice is linked to the selected booking and its recorded price.">
        <x-invoice-parties :booking="$booking" :client="$booking->client" />
        <div class="detail-section"><dl class="detail-grid"><div><dt>Invoice number</dt><dd>Assigned when created</dd></div><div><dt>Booking ID</dt><dd>Booking #{{ $booking->id }}</dd></div><div><dt>Event date</dt><dd>{{ $booking->event_date->format('d M Y') }}</dd></div><div><dt>Booking status</dt><dd><x-ui.status :value="$booking->booking_status" /></dd></div></dl></div>
        <div class="detail-section"><h2 class="mb-5">Billing details</h2><dl class="detail-grid"><div><dt>Invoice total</dt><dd class="price">LKR {{ $booking->package_price }}</dd></div><div><dt>Issue date</dt><dd>{{ today()->toDateString() }}</dd></div><div><dt>Due date (event date)</dt><dd>{{ $booking->event_date->format('d M Y') }}</dd></div></dl><p class="field-help">The invoice uses the booking's recorded price. Its total and booking details cannot be changed after creation.</p></div>
        <form method="POST" action="{{ route('photographer.invoices.store', $booking) }}">
            @csrf
            <div class="detail-section"><x-form-field name="notes" label="Notes (optional, visible to the client)" type="textarea" rows="4" maxlength="10000" /></div>
            <div class="form-footer"><button class="btn btn-primary" type="submit">Create invoice</button><a class="btn btn-secondary" href="{{ route('photographer.bookings.show', $booking) }}">Back to booking</a></div>
        </form>
    </x-ui.panel>
</x-dashboard-shell>
