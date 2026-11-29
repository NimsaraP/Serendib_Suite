<x-dashboard-shell title="My Bookings" description="Track your requests and event progress in one place.">
    @if ($portal === 'client')
        <x-slot:hero><x-ui.hero title="My Bookings" image="bookings-hero" eyebrow="Your photography plans" description="Track your requests and event progress in one place." class="compact" /></x-slot:hero>
    @endif
    <x-ui.panel title="All bookings" description="View booking details and follow their current status." :class="$portal === 'photographer' ? 'panel-table' : ''">
        <div class="{{ $portal === 'photographer' ? 'p-6' : 'mb-6' }}">
            <form method="GET" class="filter-form">
                <div class="wide"><x-form-field name="q" label="{{ $portal === 'photographer' ? 'Search booking reference / client / package' : 'Search booking reference / package' }}" :value="request('q')" maxlength="100" /></div>
                <div class="form-field"><label for="status">Booking status</label><select id="status" name="status"><option value="">All bookings</option>@foreach (['pending', 'accepted', 'rejected', 'cancelled'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
                <div class="form-field"><label for="event_status">Event status</label><select id="event_status" name="event_status"><option value="">All events</option>@foreach (['upcoming', 'completed', 'cancelled'] as $status)<option value="{{ $status }}" @selected(request('event_status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
                <div class="filter-actions"><button type="submit" class="btn btn-primary">Filter</button><a class="underline" href="{{ route($portal.'.bookings.index') }}">Clear filters</a><span class="muted text-xs">{{ $bookings->total() }} matching bookings</span></div>
            </form>
        </div>
        @if ($bookings->isEmpty())
            <x-ui.empty title="No bookings match your filters." description="Your booking records will appear here." />
        @elseif ($portal === 'photographer')
            <div class="table-scroll" tabindex="0" aria-label="Bookings, scroll horizontally on smaller screens">
                <table class="data-table"><caption class="sr-only">Photographer booking management</caption><thead><tr><th scope="col">Booking ID</th><th scope="col">Package</th><th scope="col">Event date</th><th scope="col">Booking status</th><th scope="col">Event status</th><th scope="col">Actions</th></tr></thead><tbody>
                    @foreach ($bookings as $booking)
                        <tr><td><strong>#{{ $booking->id }}</strong><p class="muted">{{ $booking->client?->full_name ?? 'Client unavailable' }}</p></td><td>{{ $booking->package?->package_name ?? 'Package unavailable' }}<p class="muted">Booked price: {{ $booking->package_price }}</p></td><td>{{ $booking->event_date->format('d M Y') }}</td><td><x-ui.status :value="$booking->booking_status" /></td><td><x-ui.status :value="$booking->event_status" /></td><td><div class="table-actions"><a class="btn btn-soft btn-small" href="{{ route('photographer.bookings.show', $booking) }}">View</a>@if ($booking->canBeDecided())<form method="POST" action="{{ route('photographer.bookings.update', $booking) }}">@csrf @method('PATCH')<button class="btn btn-secondary btn-small" type="submit" name="action" value="accept">Accept</button><button class="btn btn-danger btn-small" type="submit" name="action" value="reject">Reject</button></form>@endif</div></td></tr>
                    @endforeach
                </tbody></table>
            </div>
        @else
            <div class="stack">
                @foreach ($bookings as $booking)
                    <article class="booking-card">
                        <img src="{{ asset('images/figma/booking-card-'.(($loop->index % 3) + 1).'.png') }}" alt="" class="booking-card-image" loading="lazy">
                        <div class="booking-card-content"><div class="page-actions mb-3"><div><p class="eyebrow">Booking ID</p><strong>Booking #{{ $booking->id }}</strong></div><div class="action-row"><x-ui.status :value="$booking->booking_status" /><x-ui.status :value="$booking->event_status" /></div><a class="btn btn-primary btn-small" href="{{ route('client.bookings.show', $booking) }}">View Details</a></div><div class="detail-grid"><div><dt>Package</dt><dd>{{ $booking->package->package_name }}</dd></div><div><dt>Event date / booked price</dt><dd>{{ $booking->event_date->format('d M Y') }} · LKR {{ $booking->package_price }}</dd></div></div></div>
                    </article>
                @endforeach
            </div>
            <p class="field-help mt-4">Photography thumbnails are illustrative.</p>
        @endif
        <div class="{{ $portal === 'photographer' ? 'table-footer' : 'mt-6' }}">{{ $bookings->links() }}</div>
    </x-ui.panel>
</x-dashboard-shell>
