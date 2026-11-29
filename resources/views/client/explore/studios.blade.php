<x-dashboard-shell title="Explore Studios">
    <x-slot:hero><x-ui.hero title="Explore Studios" image="explore-hero" eyebrow="Find your photographer" description="Find a photographer and a package that fit your next event." /></x-slot:hero>
    <x-ui.panel>@include('client.explore._filters')</x-ui.panel>
    <div class="page-actions mt-8"><div><h2>Studios to explore</h2><p class="muted">Discover photographers and book a session that suits you.</p></div><span class="status status-neutral">{{ $studios->total() }} studios</span></div>
    @if ($studios->isEmpty())
        <x-ui.panel><x-ui.empty title="No studios match your search." description="Try a different studio name or location." /></x-ui.panel>
    @else
        <div class="card-grid">
            @foreach ($studios as $studio)
                <article class="explore-card">
                    <div class="explore-card-image"><img src="{{ asset('images/figma/studio-card-'.(($loop->index % 3) + 1).'.png') }}" alt="" loading="lazy"><span class="image-note">Photography inspiration</span></div>
                    <div class="explore-card-body"><p><x-ui.icon name="map-pin" /> {{ $studio->location }}</p><h2>{{ $studio->studio_name }}</h2><p>{{ Str::limit($studio->description, 150) }}</p><div class="explore-card-footer"><span class="muted text-xs">Explore available packages</span><a class="btn btn-primary" href="{{ route('client.studios.show', $studio) }}">View Studio</a></div></div>
                </article>
            @endforeach
        </div>
    @endif
    <div class="mt-6">{{ $studios->links() }}</div>
</x-dashboard-shell>
