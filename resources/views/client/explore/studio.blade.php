<x-dashboard-shell :title="$studio->studio_name">
    <x-slot:hero><section class="page-hero studio-hero">
        <img class="hero-image" src="{{ asset('images/figma/studio-hero.png') }}" alt=""><div class="hero-shade"></div>
        <div class="hero-copy"><p class="eyebrow">Discover your studio</p><h1>{{ $studio->studio_name }}</h1><p>{{ $studio->location }}</p><a class="btn btn-secondary" href="{{ route('client.studios.index') }}">All studios</a></div>
        <img class="studio-hero-accent" src="{{ asset('images/figma/studio-accent.png') }}" alt="">
    </section></x-slot:hero>
    <div class="detail-layout mb-10">
        <x-ui.panel title="About the studio"><p class="whitespace-pre-line break-words">{{ $studio->description ?: 'Discover the available photography packages from this studio.' }}</p><div class="notice notice-warm mt-6 mb-0"><x-ui.icon name="map-pin" /> {{ $studio->location }}</div></x-ui.panel>
        <x-ui.panel title="Contact information" class="contact-panel"><dl class="detail-grid"><div class="wide"><dt>Studio email</dt><dd>{{ $studio->contact_email }}</dd></div><div class="wide"><dt>Studio phone</dt><dd>{{ $studio->contact_phone ?: 'Not provided' }}</dd></div><div class="wide"><dt>Address / location</dt><dd>{{ $studio->location }}</dd></div></dl></x-ui.panel>
    </div>
    <div class="page-actions"><div><p class="eyebrow">Studio packages</p><h2>Available packages</h2></div><span class="status status-neutral">{{ $packages->total() }} packages</span></div>
    <x-ui.panel class="mb-6">@include('client.explore._filters', ['packageFilters' => true])</x-ui.panel>
    @include('client.explore._packages')
</x-dashboard-shell>
