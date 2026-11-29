<x-dashboard-shell title="Request a Booking">
    <x-slot:hero><x-ui.hero title="Request a Booking" image="booking-hero" eyebrow="Your next moment" description="Tell the photographer about your event. Your request will be reviewed before acceptance." class="compact" /></x-slot:hero>
    <div class="detail-layout">
        <x-ui.panel title="Event details">
            <div class="selection-summary"><img src="{{ asset('images/figma/booking-thumb.png') }}" alt=""><div><p class="eyebrow">Your selection</p><strong>{{ $package->package_name }}</strong><p class="muted">{{ $package->studio?->studio_name ?? 'Independent photographer' }}</p></div><x-ui.status value="Available" /></div>
            <p class="muted mb-6">The photographer will review your event date before accepting.</p>
            <form method="POST" action="{{ route('client.bookings.store', $package) }}" class="stack">
                @csrf
                <x-form-field name="event_date" label="Event date" type="date" :min="today()->addDay()->toDateString()" required />
                <x-form-field name="event_location" label="Event location" maxlength="255" required />
                <x-form-field name="special_requirements" label="Special requirements (optional)" type="textarea" rows="5" maxlength="10000" />
                <div class="form-footer"><button type="submit" class="btn btn-primary">Submit booking request</button><a class="btn btn-secondary" href="{{ route('client.packages.show', $package) }}">Back to package</a></div>
            </form>
        </x-ui.panel>
        <div class="stack"><x-ui.panel title="Your selection" eyebrow="Booking summary"><p class="mb-3 font-semibold">{{ $package->package_name }}</p><p class="muted mb-6">{{ $package->duration_hours }} hours</p><p class="eyebrow">Package price</p><p class="price price-large"><span class="money-prefix">LKR</span>{{ $package->price }}</p></x-ui.panel><x-ui.panel title="What happens next?" class="contact-panel"><p>Your booking starts as Pending. The photographer reviews the event details and their schedule before accepting your request.</p><p class="field-help mt-4">You can follow its progress in My Bookings.</p></x-ui.panel></div>
    </div>
</x-dashboard-shell>
