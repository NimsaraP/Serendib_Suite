<x-dashboard-shell :title="$package->package_name">
    <x-slot:hero><x-ui.hero :title="$package->package_name" image="package-hero" eyebrow="Your photography experience" :description="$package->studio?->studio_name ?? 'Independent photography package'" /></x-slot:hero>
    <div class="page-actions"><a class="btn btn-secondary" href="{{ route('client.packages.index') }}">All packages</a>@if ($package->studio)<a class="underline" href="{{ route('client.studios.show', $package->studio) }}">{{ $package->studio->studio_name }}</a>@endif</div>
    <div class="detail-layout">
        <div class="stack"><x-ui.panel title="Package overview" eyebrow="About this package"><p class="whitespace-pre-line break-words">{{ $package->description ?: 'Explore what is included in this photography experience.' }}</p></x-ui.panel>
            <x-ui.panel title="What's Included" eyebrow="Package inclusions"><ul class="inclusion-list">@forelse ($package->items as $item)<li>{{ $item->item_name }}</li>@empty<li>No included items recorded.</li>@endforelse</ul></x-ui.panel>
        </div>
        <x-ui.panel title="Package at a glance" eyebrow="Summary"><p class="eyebrow">Duration</p><p class="mb-6"><x-ui.icon name="clock" /> {{ $package->duration_hours }} hours</p><p class="eyebrow">Price</p><p class="price price-large"><span class="money-prefix">LKR</span>{{ $package->price }}</p><p class="field-help mb-6">No payment is collected when you submit a request.</p><a class="btn btn-primary w-full" href="{{ route('client.bookings.create', $package) }}">Request booking</a><p class="field-help mt-4">Your request is sent to the photographer. It is not confirmed until accepted.</p></x-ui.panel>
    </div>
</x-dashboard-shell>
