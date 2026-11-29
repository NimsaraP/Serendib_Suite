<x-dashboard-shell title="Photography Packages" description="Manage your photography packages, pricing and availability.">
    <div class="page-actions"><p class="muted">{{ $packages->total() }} {{ Str::plural('package', $packages->total()) }}</p><a class="btn btn-primary" href="{{ route('photographer.packages.create') }}">Create package</a></div>
    <x-ui.panel title="Package List" description="Your current packages and their availability." class="panel-table">
        @if ($packages->isEmpty())
            <x-ui.empty title="No packages yet" description="Create your first package with a price, duration, and included items." />
        @else
            <div class="table-scroll" tabindex="0" aria-label="Photography packages, scroll horizontally on smaller screens">
                <table class="data-table"><caption class="sr-only">Your photography packages</caption><thead><tr><th scope="col">Package name</th><th scope="col">Description</th><th scope="col">Duration</th><th scope="col">Price (LKR)</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>
                    @foreach ($packages as $package)
                        <tr>
                            <td><a class="table-title" href="{{ route('photographer.packages.show', $package) }}"><img class="table-thumb" src="{{ asset('images/figma/package-thumb-'.(($loop->index % 5) + 1).'.png') }}" alt="" loading="lazy">{{ $package->package_name }}</a></td>
                            <td class="muted">{{ Str::limit($package->description, 110) }}<p>{{ $package->studio?->studio_name ?? 'No studio assigned' }}</p>@if (! $package->studio)<p class="field-help">Studio required for new bookings.</p>@endif</td>
                            <td><x-ui.icon name="clock" /> {{ $package->duration_hours }} hours</td><td>LKR {{ $package->price }}</td><td><x-ui.status :value="$package->is_active ? 'Active' : 'Inactive'" /></td>
                            <td><div class="table-actions"><a class="btn btn-soft btn-small" href="{{ route('photographer.packages.show', $package) }}">View</a><a class="btn btn-secondary btn-small" href="{{ route('photographer.packages.edit', $package) }}">Edit package</a><form method="POST" action="{{ route('photographer.packages.status', $package) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $package->is_active ? '0' : '1' }}"><button class="btn btn-secondary btn-small" type="submit">{{ $package->is_active ? 'Deactivate' : 'Activate' }}</button></form></div></td>
                        </tr>
                    @endforeach
                </tbody></table>
            </div>
        @endif
        <div class="table-footer">Photography thumbnails are illustrative. {{ $packages->links() }}</div>
    </x-ui.panel>
</x-dashboard-shell>
