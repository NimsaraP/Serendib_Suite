<x-dashboard-shell :title="'Booking #'.$booking->id">
    @if ($portal === 'client')
        <x-slot:hero><x-ui.hero title="Booking Details" image="booking-detail-hero" eyebrow="Your booking" :description="'Booking #'.$booking->id.' · Requested on '.$booking->booking_date->format('d M Y')" class="compact" /></x-slot:hero>
    @endif
    <div class="page-actions"><a class="btn btn-secondary" href="{{ route($portal.'.bookings.index') }}">All bookings</a><x-ui.status :value="$booking->booking_status" /></div>
    <div class="detail-layout">
        <x-ui.panel title="Booking Information" description="Package and event details recorded for this booking.">
            <div class="detail-section"><dl class="detail-grid">
                <div><dt>Booking ID</dt><dd>Booking #{{ $booking->id }}</dd></div><div><dt>Requested on</dt><dd>{{ $booking->booking_date->format('d M Y') }}</dd></div>
                @if ($portal === 'photographer')
                    <div><dt>Client (current profile)</dt><dd>{{ $booking->client?->full_name ?? 'Client unavailable' }}</dd></div>
                    <div><dt>Client email</dt><dd>{{ $booking->client?->email ?? 'Not provided' }}</dd></div>
                    <div><dt>Client phone</dt><dd>{{ $booking->client?->phone ?: 'Not provided' }}</dd></div>
                    <div><dt>Client address</dt><dd class="whitespace-pre-line">{{ $booking->client?->address ?: 'Not provided' }}</dd></div>
                @endif
                <div><dt>Studio</dt><dd>{{ $booking->studio?->studio_name ?? 'No studio assigned' }}</dd></div>
            </dl></div>
            <div class="detail-section"><dl class="detail-grid"><div><dt>Package</dt><dd>{{ $booking->package->package_name }}</dd></div><div><dt>Booked price</dt><dd>LKR {{ $booking->package_price }}</dd></div><div><dt>Event date</dt><dd>{{ $booking->event_date->format('d M Y') }}</dd></div><div><dt>Event location</dt><dd><x-ui.icon name="map-pin" /> {{ $booking->event_location }}</dd></div></dl></div>
            <div class="detail-section"><p class="eyebrow">Special requirements</p><p class="whitespace-pre-line break-words">{{ $booking->special_requirements ?: 'None provided.' }}</p></div>
            @if ($booking->invoice && auth()->user()->can('view', $booking->invoice))
                <div class="form-footer"><a class="btn btn-secondary break-all" href="{{ route($portal.'.invoices.show', $booking->invoice) }}">View invoice {{ $booking->invoice->invoice_number }}</a></div>
            @elseif ($portal === 'photographer' && $booking->canBeInvoiced() && ! $booking->invoice)
                <div class="form-footer"><a class="btn btn-primary" href="{{ route('photographer.invoices.create', $booking) }}">Create invoice</a></div>
            @endif
        </x-ui.panel>
        <div class="stack">
            <x-ui.panel title="Current status">
                <p class="eyebrow">Booking status</p><x-ui.status :value="$booking->booking_status" />
                <div class="detail-section mt-6"><p class="eyebrow">Event status</p><x-ui.status :value="$booking->event_status" /></div>
                @if ($portal === 'client')
                    <p class="field-help mt-4">Pending requests can be cancelled before the event date.</p>
                    @if ($booking->canBeCancelled())<form method="POST" action="{{ route('client.bookings.cancel', $booking) }}" class="form-footer">@csrf @method('PATCH')<button class="btn btn-danger" type="submit">Cancel booking request</button></form>@endif
                @else
                    @if ($booking->canBeDecided())
                        <p class="field-help mt-4">Review your schedule before accepting this request.</p>
                        <form method="POST" action="{{ route('photographer.bookings.update', $booking) }}" class="form-footer">@csrf @method('PATCH')<button class="btn btn-primary" type="submit" name="action" value="accept">Accept request</button><button class="btn btn-danger" type="submit" name="action" value="reject">Reject request</button></form>
                    @elseif ($booking->canBeCompleted())
                        <form method="POST" action="{{ route('photographer.bookings.update', $booking) }}" class="form-footer">@csrf @method('PATCH')<button class="btn btn-primary" type="submit" name="action" value="complete">Mark event completed</button></form>
                    @endif
                @endif
            </x-ui.panel>
            @if ($portal === 'client')<div class="explore-card"><div class="explore-card-image"><img src="{{ asset('images/figma/booking-detail-hero.png') }}" alt=""><span class="image-note">Photography inspiration</span></div><div class="explore-card-body"><p class="eyebrow">Your selection</p><h2>{{ $booking->package->package_name }}</h2><p>{{ $booking->studio?->studio_name ?? 'Independent photographer' }}</p></div></div>@endif
        </div>
    </div>
</x-dashboard-shell>
