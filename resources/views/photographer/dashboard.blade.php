<x-dashboard-shell title="Photographer Dashboard">
    <x-dashboard-stats :stats="$stats" />
    <div class="grid gap-4 sm:grid-cols-2">
        <section class="rounded-xl border border-warm-border p-5">
            <h2 class="mb-2 text-xl font-semibold">Studios</h2>
            @if ($stats['Studios'] === 0)
                <p class="mb-3">No studios yet. Add your first studio to get started.</p>
            @endif
            <div class="flex flex-wrap gap-4">
                <a href="{{ route('photographer.studios.index') }}" class="underline">Manage studios</a>
                <a href="{{ route('photographer.studios.create') }}" class="underline">Create studio</a>
            </div>
        </section>
        <section class="rounded-xl border border-warm-border p-5">
            <h2 class="mb-2 text-xl font-semibold">Packages</h2>
            @if ($stats['Packages'] === 0)
                <p class="mb-3">No packages yet. Add a package with its price and included items.</p>
            @endif
            <div class="flex flex-wrap gap-4">
                <a href="{{ route('photographer.packages.index') }}" class="underline">Manage packages</a>
                <a href="{{ route('photographer.packages.create') }}" class="underline">Create package</a>
            </div>
        </section>
    </div>
</x-dashboard-shell>
