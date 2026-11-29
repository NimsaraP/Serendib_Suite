<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head><x-app-head :title="$title ?? 'Authentication'" /></head>
<body class="guest-body">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="app-header guest-header">
        <x-brand />
        <span class="portal-label">{{ $portalSubtitle ?? 'Client & Photographer Portal' }}</span>
    </header>
    <main id="main-content" class="auth-workspace" tabindex="-1">{{ $slot }}</main>
</body>
</html>

