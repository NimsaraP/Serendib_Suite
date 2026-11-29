@props(['title', 'image', 'eyebrow' => 'Capture your moments', 'description' => null])
<section {{ $attributes->class(['page-hero']) }}>
    <img src="{{ asset('images/figma/'.$image.'.png') }}" alt="" class="hero-image" fetchpriority="high">
    <div class="hero-shade"></div>
    <div class="hero-copy">
        <p class="eyebrow">{{ $eyebrow }}</p>
        <h1>{{ $title }}</h1>
        @if ($description)<p>{{ $description }}</p>@endif
        {{ $slot }}
    </div>
</section>
