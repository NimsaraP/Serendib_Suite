@props(['label', 'name', 'type' => 'text', 'value' => null])

<div class="space-y-2">
    <label for="{{ $name }}" class="block text-sm font-medium">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" {{ $attributes->class(['block w-full rounded-lg border border-input-border bg-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-dark']) }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attributes->class(['block w-full rounded-lg border border-input-border bg-white px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand-dark']) }}>
    @endif
    @error($name)
        <p class="text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
