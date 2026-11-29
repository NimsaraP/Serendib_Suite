@props(['title' => null, 'description' => null, 'eyebrow' => null])
<section {{ $attributes->class(['panel']) }}>
    @if ($title || isset($actions))
        <header class="panel-heading">
            <div>
                @if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif
                @if ($title)<h2>{{ $title }}</h2>@endif
                @if ($description)<p>{{ $description }}</p>@endif
            </div>
            {{ $actions ?? '' }}
        </header>
    @endif
    <div class="panel-body">{{ $slot }}</div>
</section>
