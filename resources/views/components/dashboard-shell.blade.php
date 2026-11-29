@props(['title', 'description' => null])
@php
    $photographer = auth()->user()->isPhotographer();
    $portal = $photographer ? 'photographer' : 'client';
    $links = $photographer
        ? ['Dashboard' => ['dashboard', 'nav-dashboard'], 'Studios' => ['studios.index', 'nav-studios'], 'Packages' => ['packages.index', 'nav-packages'], 'Bookings' => ['bookings.index', 'nav-bookings'], 'Invoices' => ['invoices.index', 'nav-invoices']]
        : ['Dashboard' => ['dashboard', 'nav-dashboard'], 'Explore studios' => ['studios.index', 'nav-studios'], 'Explore packages' => ['packages.index', 'nav-packages'], 'Bookings' => ['bookings.index', 'nav-bookings'], 'Invoices' => ['invoices.index', 'nav-invoices'], 'Client Profile' => ['profile.show', 'nav-dashboard']];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><x-app-head :title="$title" /></head>
<body class="app-body role-{{ $portal }}">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="app-header">
        <x-brand />
        <button class="menu-toggle btn btn-secondary" type="button" data-menu-toggle aria-expanded="false" aria-controls="workspace-nav">Menu</button>
        @unless ($photographer)
            <nav id="workspace-nav" class="client-nav" aria-label="Account navigation">
                @foreach ($links as $label => [$destination, $icon])
                    @php($active = request()->routeIs($portal.'.'.explode('.', $destination)[0].'*'))
                    <a href="{{ route($portal.'.'.$destination) }}" @if ($active) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        @endunless
        <x-account-menu />
    </header>
    <div class="app-workspace">
        @if ($photographer)
            <aside class="sidebar" id="workspace-nav">
                <p class="workspace-label">Photographer workspace</p>
                <nav aria-label="Account navigation">
                    @foreach ($links as $label => [$destination, $icon])
                        @php($active = request()->routeIs($portal.'.'.explode('.', $destination)[0].'*'))
                        <a href="{{ route($portal.'.'.$destination) }}" @if ($active) aria-current="page" @endif><x-ui.icon :name="$icon" /><span>{{ $label }}</span></a>
                    @endforeach
                </nav>
                <form method="POST" action="{{ route('logout') }}" class="sidebar-logout">@csrf<button type="submit"><x-ui.icon name="nav-logout" />Log out</button></form>
            </aside>
        @endif
        <div class="workspace-main">
            @if ($photographer)<div class="workspace-band">{{ $title }}</div>@endif
            {{ $hero ?? '' }}
            <main id="main-content" class="page-content" tabindex="-1">
                @unless (isset($hero))
                    <header class="page-intro">
                        @unless ($photographer)<p class="eyebrow">Your photography experience</p>@endunless
                        <h1>{{ $title }}</h1>
                        @if ($description)<p>{{ $description }}</p>@endif
                    </header>
                @endunless
                @if (session('status'))
                    <div class="notice notice-success" role="status">
                        @if (session('status') === 'Booking request submitted.')<x-ui.icon name="booking-check" />@endif
                        {{ session('status') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="notice notice-error" tabindex="-1" data-validation-summary>
                        <p class="font-semibold">Please correct the following:</p>
                        <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
