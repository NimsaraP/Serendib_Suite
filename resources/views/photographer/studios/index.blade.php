<x-dashboard-shell title="My Studios">
    <a href="{{ route('photographer.studios.create') }}" class="mb-6 inline-block rounded-lg bg-brand-dark px-4 py-2 text-white">Create studio</a>
    <div class="grid gap-4 sm:grid-cols-2">
        @forelse ($studios as $studio)
            <article class="rounded-xl border border-warm-border p-5">
                <h2 class="mb-2 text-xl font-semibold"><a class="underline" href="{{ route('photographer.studios.show', $studio) }}">{{ $studio->studio_name }}</a></h2>
                <p class="mb-3 break-words">{{ $studio->location }}</p>
                <a href="{{ route('photographer.studios.edit', $studio) }}" class="underline">Edit studio</a>
            </article>
        @empty
            <p>No studios yet. Create your first studio to share your location and contact details.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $studios->links() }}</div>
</x-dashboard-shell>
