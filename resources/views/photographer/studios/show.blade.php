<x-dashboard-shell :title="$studio->studio_name">
    <div class="mb-6 flex flex-wrap gap-4">
        <a href="{{ route('photographer.studios.index') }}" class="underline">All studios</a>
        <a href="{{ route('photographer.studios.edit', $studio) }}" class="underline">Edit studio</a>
    </div>
    <dl class="grid gap-5 sm:grid-cols-2">
        <div><dt class="font-semibold">Location</dt><dd class="break-words">{{ $studio->location }}</dd></div>
        <div><dt class="font-semibold">Contact email</dt><dd class="break-words">{{ $studio->contact_email }}</dd></div>
        <div><dt class="font-semibold">Contact phone</dt><dd>{{ $studio->contact_phone ?: 'Not provided' }}</dd></div>
        <div class="sm:col-span-2"><dt class="font-semibold">Description</dt><dd class="whitespace-pre-line break-words">{{ $studio->description ?: 'No description provided.' }}</dd></div>
    </dl>
</x-dashboard-shell>
