<x-dashboard-shell title="My Invoices" description="Review invoices and recorded payments for your bookings.">
    <x-invoice-totals />
    @if ($portal === 'photographer')<div class="page-actions"><p class="muted">Create invoices from accepted bookings.</p><a class="btn btn-primary" href="{{ route('photographer.bookings.index') }}">View bookings to create an invoice</a></div>@endif
    <x-ui.panel title="All invoices" description="Your invoice records and payment statuses." class="panel-table">
        <div class="p-6">
            <form method="GET" class="filter-form">
                <x-form-field name="q" label="{{ $portal === 'photographer' ? 'Search invoice / booking / client / package' : 'Search invoice / booking / package' }}" :value="request('q')" maxlength="100" />
                <div class="form-field"><label for="status">Payment status</label><select id="status" name="status"><option value="">All invoices</option>@foreach (['Unpaid', 'Partially Paid', 'Paid'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>@endforeach</select></div>
                <div class="filter-actions"><button class="btn btn-primary" type="submit">Filter</button><a class="underline" href="{{ route($portal.'.invoices.index') }}">Clear filters</a></div>
            </form>
        </div>
        @if ($invoices->isEmpty())
            <x-ui.empty title="No invoices match your filters." description="Invoices for your bookings will appear here." />
        @else
            <div class="table-scroll" tabindex="0" aria-label="Invoices, scroll horizontally on smaller screens">
                <table class="data-table"><caption class="sr-only">Your invoice records; names reflect current profiles</caption><thead><tr><th scope="col">Invoice ID</th><th scope="col">Booking / package</th><th scope="col">{{ $portal === 'photographer' ? 'Client (current)' : 'Studio' }}</th><th scope="col">Issue date</th><th scope="col">Due date</th><th scope="col">Total (LKR)</th><th scope="col">Payment status</th><th scope="col">Action</th></tr></thead><tbody>
                    @foreach ($invoices as $invoice)
                        <tr><td class="invoice-reference">{{ $invoice->invoice_number }}</td>
                            <td>@if ($invoice->booking)<a class="underline" href="{{ route($portal.'.bookings.show', $invoice->booking) }}">Booking #{{ $invoice->booking_id }}</a>@else Booking unavailable @endif<p class="muted">{{ $invoice->booking?->package?->package_name ?? 'Package unavailable' }}</p></td>
                            <td>{{ $portal === 'photographer' ? ($invoice->client?->full_name ?? 'Client unavailable') : ($invoice->booking?->studio?->studio_name ?? 'No studio assigned') }}</td>
                            <td>{{ $invoice->issue_date->format('d M Y') }}</td><td>{{ $invoice->due_date->format('d M Y') }}</td>
                            <td><strong>{{ $invoice->total_amount }}</strong><p class="muted">Balance: {{ $invoice->balance_due }}</p></td>
                            <td><x-ui.status :value="$invoice->payment_status" /></td><td><a class="btn btn-soft btn-small" href="{{ route($portal.'.invoices.show', $invoice) }}">View Invoice</a></td>
                        </tr>
                    @endforeach
                </tbody></table>
            </div>
        @endif
        <div class="table-footer">{{ $invoices->links() }}</div>
    </x-ui.panel>
</x-dashboard-shell>
