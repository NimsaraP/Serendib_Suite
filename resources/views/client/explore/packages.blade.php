<x-dashboard-shell title="Explore Packages" description="Find a photography experience for your next moment.">
    <x-ui.panel>@include('client.explore._filters', ['packageFilters' => true])</x-ui.panel>
    <div class="page-actions mt-8"><h2>Available Packages</h2><span class="status status-neutral">{{ $packages->total() }} packages</span></div>
    @include('client.explore._packages')
</x-dashboard-shell>
