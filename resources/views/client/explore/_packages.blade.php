<div class="card-grid">
    @forelse ($packages as $package)
        <article class="explore-card"><div class="explore-card-body">
            <p class="eyebrow">Photography package</p><h2><a href="{{ route('client.packages.show', $package) }}">{{ $package->package_name }}</a></h2><p>{{ Str::limit($package->description, 150) }}</p>
            <div class="explore-card-footer"><span class="muted"><x-ui.icon name="clock" /> {{ $package->duration_hours }} hours</span><strong class="price text-xl">LKR {{ $package->price }}</strong><a class="btn btn-secondary w-full" href="{{ route('client.packages.show', $package) }}">View Package</a><a class="underline text-xs" href="{{ route('client.bookings.create', $package) }}">Request booking</a></div>
        </div></article>
    @empty
        <div class="panel col-span-full"><x-ui.empty title="No available packages match your search." description="Try a different price range, duration, or search term." /></div>
    @endforelse
</div>
<div class="mt-6">{{ $packages->links() }}</div>
