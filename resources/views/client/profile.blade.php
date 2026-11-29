<x-dashboard-shell title="Client Profile" description="View and update your personal and contact information.">
    <x-slot:hero><x-ui.hero title="Client Profile" image="explore-hero" eyebrow="Your account" description="View and update your personal and contact information." class="compact" /></x-slot:hero>
    <div class="detail-layout">
        <x-ui.panel title="Your details" description="Keep your name and contact information up to date.">
            <form method="POST" action="{{ route('client.profile.update') }}">
                @csrf @method('PATCH')
                <div class="form-grid">
                    <div class="wide"><x-form-field name="full_name" label="Full name" :value="$user->full_name" required maxlength="255" autocomplete="name" /></div>
                    <x-form-field name="email" label="Email" type="email" :value="$user->email" required maxlength="255" autocomplete="email" />
                    <x-form-field name="phone" label="Phone (optional)" type="tel" :value="$user->phone" maxlength="20" autocomplete="tel" />
                    <div class="wide"><x-form-field name="address" label="Address (optional)" type="textarea" :value="$user->address" maxlength="5000" autocomplete="street-address" rows="3" /></div>
                    <div class="wide"><x-form-field name="current_password" label="Current password (required when changing email)" type="password" autocomplete="current-password" aria-describedby="email-change-help" /><p id="email-change-help" class="field-help">Your email is used to log in. Confirm your current password only when changing it. Your password will not be changed.</p></div>
                </div>
                <div class="form-footer"><button class="btn btn-primary" type="submit">Save changes</button><a class="btn btn-secondary" href="{{ route('client.profile.show') }}">Cancel</a></div>
            </form>
        </x-ui.panel>
        <x-ui.panel title="Your account">
            <p class="eyebrow">Client</p><h2>{{ $user->full_name }}</h2>
            <p class="muted break-words mt-4">{{ $user->email }}</p>
            <p class="field-help mt-4">This page updates your current profile. Booking references, stored prices, issued invoice amounts and dates remain unchanged.</p>
            <a class="btn btn-secondary mt-6" href="{{ route('client.dashboard') }}">Back to dashboard</a>
        </x-ui.panel>
    </div>
</x-dashboard-shell>
