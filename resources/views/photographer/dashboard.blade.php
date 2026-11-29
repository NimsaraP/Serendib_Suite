<x-dashboard-shell title="Photographer Dashboard">
    <div class="page-actions"><div><h2>Welcome back, {{ auth()->user()->full_name }}</h2><p class="muted">Here's an overview of your bookings and upcoming events.</p></div></div>
    <x-dashboard-activity />
    <div class="quick-links">
        <a class="btn btn-secondary" href="{{ route('photographer.studios.index') }}">Manage studios</a>
        <a class="btn btn-primary" href="{{ route('photographer.studios.create') }}">Create studio</a>
        <a class="btn btn-secondary" href="{{ route('photographer.packages.index') }}">Manage packages</a>
        <a class="btn btn-primary" href="{{ route('photographer.packages.create') }}">Create package</a>
        <a class="btn btn-secondary" href="{{ route('photographer.bookings.index') }}">Manage bookings</a>
        <a class="btn btn-secondary" href="{{ route('photographer.invoices.index') }}">Manage invoices</a>
    </div>
    @if ($stats['Studios'] === 0 || $stats['Packages'] === 0)
        <x-ui.panel title="Build your photography workspace">
            @if ($stats['Studios'] === 0)<p class="muted">No studios yet. Add your first studio to get started.</p>@endif
            @if ($stats['Packages'] === 0)<p class="muted">No packages yet. Add a package with its price and included items.</p>@endif
        </x-ui.panel>
    @endif
</x-dashboard-shell>
