<x-dashboard-shell title="Client Dashboard">
    <x-slot:hero>
        <section class="client-welcome">
            <div class="welcome-main">
                <img class="hero-image" src="{{ asset('images/figma/client-hero.png') }}" alt="">
                <div class="hero-shade"></div>
                <div class="hero-copy">
                    <p class="eyebrow">Capture your moments</p>
                    <h1>Welcome back,<br>{{ auth()->user()->full_name }}</h1>
                    <p>Here's an overview of your bookings and invoices.</p>
                    <a href="{{ route('client.studios.index') }}" class="btn btn-primary"><x-ui.icon name="client-camera" />Explore studios</a>
                </div>
            </div>
            <div class="welcome-side"><img src="{{ asset('images/figma/client-accent.png') }}" alt=""><div><p class="eyebrow">Photography, thoughtfully booked</p><h2>Your next moment starts here.</h2><a class="underline" href="{{ route('client.packages.index') }}">Explore available packages</a></div></div>
        </section>
    </x-slot:hero>
    <x-dashboard-activity />
    <div class="quick-links"><a class="btn btn-secondary" href="{{ route('client.packages.index') }}">Explore packages</a><a class="btn btn-secondary" href="{{ route('client.bookings.index') }}">My bookings</a><a class="btn btn-secondary" href="{{ route('client.invoices.index') }}">My invoices</a><a class="btn btn-secondary" href="{{ route('client.profile.show') }}">Client Profile</a></div>
</x-dashboard-shell>
