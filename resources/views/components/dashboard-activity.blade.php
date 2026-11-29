<div>
    <dl class="stat-grid">
        @foreach ($summary as $label => [$count, $description])
            <div class="stat-card"><dt>{{ $label }}</dt><dd>{{ $count }}</dd><p>{{ $description }}</p></div>
        @endforeach
    </dl>
    <div class="{{ $portal === 'photographer' ? 'detail-layout' : 'stack' }}">
        <x-ui.panel title="Recent Bookings" description="Your latest booking records and their current status." class="panel-table">
            <x-slot:actions><a class="btn btn-secondary btn-small" href="{{ route($portal.'.bookings.index') }}">View all</a></x-slot:actions>
            @if ($recent->isEmpty())
                <x-ui.empty :title="$portal === 'client' ? 'You have no bookings yet.' : 'No booking requests yet.'" description="Your booking activity will appear here." />
            @else
                <div class="table-scroll" tabindex="0" aria-label="Recent bookings, scroll horizontally on smaller screens">
                    <table class="data-table">
                        <caption class="sr-only">Recent booking records</caption>
                        <thead><tr><th scope="col">{{ $portal === 'photographer' ? 'Client' : 'Studio' }}</th><th scope="col">Package</th><th scope="col">Event date</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                        <tbody>
                            @foreach ($recent as $booking)
                                <tr><td>{{ $portal === 'photographer' ? $booking->client->full_name : ($booking->studio?->studio_name ?? 'Independent photographer') }}</td><td>{{ $booking->package->package_name }}</td><td>{{ $booking->event_date->format('d M Y') }}</td><td><x-ui.status :value="$booking->booking_status" /></td><td><a class="btn btn-soft btn-small" href="{{ route($portal.'.bookings.show', $booking) }}">View</a></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.panel>
        @if ($portal === 'photographer')
            <x-ui.panel title="Confirmed Event Schedule" description="Your next accepted photography sessions.">
                @forelse ($scheduled as $booking)
                    <a class="schedule-item" href="{{ route('photographer.bookings.show', $booking) }}">
                        <span class="schedule-date"><small>{{ $booking->event_date->format('M') }}</small><strong>{{ $booking->event_date->format('d') }}</strong></span>
                        <span><strong>{{ $booking->package->package_name }}</strong><br><small class="muted">Booking #{{ $booking->id }}</small><br><x-ui.status :value="$booking->event_status" /></span>
                    </a>
                @empty
                    <p class="muted">No upcoming accepted events.</p>
                @endforelse
            </x-ui.panel>
        @else
            <x-ui.panel title="Recent Invoices" description="Your latest invoices and recorded payment statuses." class="panel-table">
                <x-slot:actions><a class="btn btn-secondary btn-small" href="{{ route('client.invoices.index') }}">View all</a></x-slot:actions>
                @if ($recentInvoices->isEmpty())
                    <x-ui.empty title="You have no invoices yet." />
                @else
                    <div class="table-scroll" tabindex="0" aria-label="Recent invoices, scroll horizontally on smaller screens">
                        <table class="data-table"><caption class="sr-only">Recent invoices</caption><thead><tr><th scope="col">Invoice</th><th scope="col">Amount</th><th scope="col">Payment status</th><th scope="col">Action</th></tr></thead><tbody>
                            @foreach ($recentInvoices as $invoice)
                                <tr><td class="break-all">{{ $invoice->invoice_number }}</td><td>LKR {{ $invoice->total_amount }}</td><td><x-ui.status :value="$invoice->payment_status" /></td><td><a class="btn btn-secondary btn-small" href="{{ route('client.invoices.show', $invoice) }}">View</a></td></tr>
                            @endforeach
                        </tbody></table>
                    </div>
                @endif
            </x-ui.panel>
        @endif
    </div>
</div>
