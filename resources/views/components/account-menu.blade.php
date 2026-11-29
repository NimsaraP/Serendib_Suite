@php
    $user = auth()->user();
    $initials = collect(explode(' ', $user->full_name))->filter()->take(2)->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))->implode('');
@endphp
<details class="account-menu">
    <summary aria-label="Account for {{ $user->full_name }}">
        <span class="avatar" aria-hidden="true">{{ $initials }}</span>
        <span class="account-identity"><strong>{{ $user->full_name }}</strong><small>{{ ucfirst($user->role) }}</small></span>
    </summary>
    <div class="account-popover">
        <p class="eyebrow">Your account</p>
        <p>{{ $user->full_name }}</p>
        <p class="muted break-words">{{ $user->email }}</p>
        @if ($user->isClient())<a class="btn btn-secondary mt-4" href="{{ route('client.profile.show') }}">Client Profile</a>@endif
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-secondary" type="submit">Log out</button></form>
    </div>
</details>
