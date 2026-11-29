@props(['title', 'description' => null])
<div class="empty-state">
    <span class="empty-mark" aria-hidden="true"><x-ui.icon name="client-camera" /></span>
    <h3>{{ $title }}</h3>
    @if ($description)<p>{{ $description }}</p>@endif
    {{ $slot }}
</div>
