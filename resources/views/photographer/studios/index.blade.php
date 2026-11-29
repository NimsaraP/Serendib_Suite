<x-dashboard-shell title="My Studios" description="Manage your studio information and contact details.">
    <div class="page-actions"><p class="muted">{{ $studios->total() }} {{ Str::plural('studio', $studios->total()) }}</p><a href="{{ route('photographer.studios.create') }}" class="btn btn-primary">Create studio</a></div>
    @if ($studios->isEmpty())
        <x-ui.panel><x-ui.empty title="No studios yet" description="Create your first studio to share your location and contact details."><a class="btn btn-primary" href="{{ route('photographer.studios.create') }}">Create studio</a></x-ui.empty></x-ui.panel>
    @else
        <div class="card-grid">
            @foreach ($studios as $studio)
                <article class="explore-card"><div class="explore-card-body">
                    <p class="eyebrow">Your studio</p><h2><a href="{{ route('photographer.studios.show', $studio) }}">{{ $studio->studio_name }}</a></h2>
                    <p><x-ui.icon name="map-pin" /> {{ $studio->location }}</p><p>{{ Str::limit($studio->description, 150) }}</p>
                    <div class="explore-card-footer"><a class="btn btn-soft" href="{{ route('photographer.studios.show', $studio) }}">View studio</a><a class="btn btn-secondary" href="{{ route('photographer.studios.edit', $studio) }}">Edit studio</a></div>
                </div></article>
            @endforeach
        </div>
    @endif
    <div class="mt-6">{{ $studios->links() }}</div>
</x-dashboard-shell>
