<x-dashboard-shell :title="$package->package_name">
    <div class="mb-6 flex flex-wrap items-center gap-4">
        <a href="{{ route('photographer.packages.index') }}" class="underline">All packages</a>
        <a href="{{ route('photographer.packages.edit', $package) }}" class="underline">Edit package</a>
        <form method="POST" action="{{ route('photographer.packages.status', $package) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="is_active" value="{{ $package->is_active ? '0' : '1' }}">
            <button type="submit" class="rounded-lg border border-brand-dark px-4 py-2">{{ $package->is_active ? 'Deactivate package' : 'Activate package' }}</button>
        </form>
    </div>
    <dl class="grid gap-5 sm:grid-cols-2">
        <div><dt class="font-semibold">Availability</dt><dd>{{ $package->is_active ? 'Active' : 'Inactive' }}</dd></div>
        <div><dt class="font-semibold">Studio</dt><dd>
            @if ($package->studio && (int) $package->studio->photographer_id === (int) auth()->id())
                <a href="{{ route('photographer.studios.show', $package->studio) }}" class="underline">{{ $package->studio->studio_name }}</a>
            @else
                No studio assigned
            @endif
        </dd></div>
        <div><dt class="font-semibold">Price</dt><dd>{{ $package->price }}</dd></div>
        <div><dt class="font-semibold">Duration</dt><dd>{{ $package->duration_hours }} hours</dd></div>
        <div class="sm:col-span-2"><dt class="font-semibold">Description</dt><dd class="whitespace-pre-line break-words">{{ $package->description ?: 'No description provided.' }}</dd></div>
    </dl>
    <h2 class="mb-3 mt-6 text-xl font-semibold">Included items</h2>
    <ul class="list-inside list-disc space-y-2 break-words">
        @forelse ($package->items as $item)
            <li>{{ $item->item_name }}</li>
        @empty
            <li>No included items recorded. Edit the package to add them.</li>
        @endforelse
    </ul>
</x-dashboard-shell>
