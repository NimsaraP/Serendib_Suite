<x-dashboard-shell title="My Packages">
    <a href="{{ route('photographer.packages.create') }}" class="mb-6 inline-block rounded-lg bg-brand-dark px-4 py-2 text-white">Create package</a>
    <div class="grid gap-4 sm:grid-cols-2">
        @forelse ($packages as $package)
            <article class="rounded-xl border border-warm-border p-5">
                <h2 class="mb-2 text-xl font-semibold"><a href="{{ route('photographer.packages.show', $package) }}" class="underline">{{ $package->package_name }}</a></h2>
                <p>{{ $package->is_active ? 'Active' : 'Inactive' }}</p>
                <p class="my-2">Price: {{ $package->price }} · {{ $package->duration_hours }} hours</p>
                <p class="mb-3">{{ $package->studio?->studio_name ?? 'No studio assigned' }} · {{ $package->items_count }} included items</p>
                <a href="{{ route('photographer.packages.edit', $package) }}" class="underline">Edit package</a>
            </article>
        @empty
            <p>No packages yet. Create your first package with a price, duration, and included items.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $packages->links() }}</div>
</x-dashboard-shell>
