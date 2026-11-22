@props(['stats'])

<dl class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach ($stats as $label => $value)
        <div class="rounded-xl border border-warm-border bg-white p-4">
            <dt class="text-sm text-brand-muted">{{ $label }}</dt>
            <dd class="mt-2 text-3xl font-semibold">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
