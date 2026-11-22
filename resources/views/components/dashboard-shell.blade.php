@props(['title'])

<x-layouts.guest>
    <x-slot:title>{{ $title }}</x-slot:title>
    <x-slot:portalSubtitle>{{ $title }}</x-slot:portalSubtitle>

    <section class="w-full max-w-4xl rounded-2xl border border-warm-border bg-warm-card p-6 sm:p-10">
        <nav aria-label="Account navigation" class="mb-8 flex flex-wrap items-center gap-4">
            <a href="{{ route('home') }}" class="underline">Home</a>
            <a href="{{ route(auth()->user()->dashboardRouteName()) }}" @if (request()->routeIs('*.dashboard')) aria-current="page" @endif class="underline">Dashboard</a>
            @if (auth()->user()->isPhotographer())
                <a href="{{ route('photographer.studios.index') }}" @if (request()->routeIs('photographer.studios.*')) aria-current="page" @endif class="underline">Studios</a>
                <a href="{{ route('photographer.packages.index') }}" @if (request()->routeIs('photographer.packages.*')) aria-current="page" @endif class="underline">Packages</a>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="ml-auto">
                @csrf
                <button type="submit" class="rounded-lg bg-brand-dark px-4 py-2 text-white">Log out</button>
            </form>
        </nav>

        <h1 class="mb-3 text-3xl font-semibold">{{ $title }}</h1>
        @if (session('status'))
            <p role="status" class="my-4 rounded-lg border border-green-200 bg-green-50 p-3 text-green-900">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div role="alert" class="my-4 rounded-lg border border-red-200 bg-red-50 p-3 text-red-800">
                <p class="font-semibold">Please correct the following:</p>
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <p class="mb-6">Welcome, {{ auth()->user()->full_name }}.</p>

        <dl class="mb-8 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-brand-muted">Email</dt>
                <dd class="break-words">{{ auth()->user()->email }}</dd>
            </div>
            <div>
                <dt class="text-sm text-brand-muted">Account role</dt>
                <dd>{{ ucfirst(auth()->user()->role) }}</dd>
            </div>
        </dl>

        {{ $slot }}
    </section>
</x-layouts.guest>
