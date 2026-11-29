<x-layouts.guest>
    <x-slot:title>Photography, thoughtfully booked</x-slot:title>
    <x-slot:portalSubtitle>Capture your moments</x-slot:portalSubtitle>
    <div class="home-layout">
        <section class="home-hero">
            <div>
                <p class="eyebrow">Your story, beautifully captured</p>
                <h1>Find the photographer who brings your moments to life.</h1>
                <p>Discover studios, find your perfect photography package, and keep your bookings and invoices together in one place.</p>
                <div class="action-row">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">Go to Dashboard</a>
                    @else
                        <a href="{{ route('register.client') }}" class="btn btn-primary">Find your photographer</a>
                        <a href="{{ route('login') }}" class="btn btn-secondary">Log in</a>
                    @endauth
                </div>
            </div>
            <img class="home-image" src="{{ asset('images/figma/client-hero.png') }}" alt="A photographer capturing a couple in a sunlit studio" fetchpriority="high">
        </section>
        <section class="home-features" aria-label="How SerendibSuite works">
            <article><p class="eyebrow">01 · Discover</p><h2>A studio for your story</h2><p>Explore photography studios and compare their available packages.</p></article>
            <article><p class="eyebrow">02 · Request</p><h2>Make room for your moment</h2><p>Share your event date and requirements. Your photographer reviews your request before accepting.</p></article>
            <article><p class="eyebrow">03 · Stay organised</p><h2>Everything, in one place</h2><p>Follow your booking and view invoices and recorded payments from your own workspace.</p></article>
        </section>
        @guest
            <div class="panel mt-8"><div class="panel-body page-actions" style="margin:0"><div><h2>Behind the lens?</h2><p class="muted">Bring your studio, packages, and client requests together.</p></div><a href="{{ route('register.photographer') }}" class="btn btn-secondary">Register as Photographer</a></div></div>
        @endguest
    </div>
</x-layouts.guest>
