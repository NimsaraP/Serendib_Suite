<div class="grid gap-5 sm:grid-cols-2">
    <x-form-field name="package_name" label="Package name" :value="$package->package_name" required maxlength="255" />
    <div class="space-y-2">
        <label for="studio_id" class="block text-sm font-medium">Studio (optional)</label>
        <select id="studio_id" name="studio_id" class="w-full rounded-lg border border-input-border bg-white px-3 py-2">
            <option value="">No studio assigned</option>
            @foreach ($studios as $studio)
                <option value="{{ $studio->id }}" @selected((string) old('studio_id', $package->studio_id) === (string) $studio->id)>{{ $studio->studio_name }}</option>
            @endforeach
        </select>
        @error('studio_id')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <x-form-field name="price" label="Price" type="number" :value="$package->price" min="0" max="99999999.99" step="0.01" required />
    <x-form-field name="duration_hours" label="Duration (hours)" type="number" :value="$package->duration_hours" min="0.1" max="999.9" step="0.1" required />
    <div class="space-y-2">
        <label for="is_active" class="block text-sm font-medium">Availability</label>
        <select id="is_active" name="is_active" class="w-full rounded-lg border border-input-border bg-white px-3 py-2" required>
            <option value="1" @selected((string) old('is_active', (int) $package->is_active) === '1')>Active</option>
            <option value="0" @selected((string) old('is_active', (int) $package->is_active) === '0')>Inactive</option>
        </select>
        @error('is_active')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <x-form-field name="description" label="Description (optional)" type="textarea" :value="$package->description" rows="4" maxlength="10000" />
    </div>
    <div class="sm:col-span-2 space-y-2">
        <x-form-field name="items_text" label="Included items" type="textarea" :value="$package->items->pluck('item_name')->implode(PHP_EOL)" rows="6" maxlength="13000" aria-describedby="items-help" required />
        <p id="items-help" class="text-sm text-brand-muted">Enter one item per line. Add, edit, or remove lines to update the package. Include 1–50 distinct items, up to 255 characters each.</p>
        @error('items')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
    </div>
</div>
<div class="mt-6 flex flex-wrap items-center gap-4">
    <button type="submit" class="rounded-lg bg-brand-dark px-4 py-2 text-white">Save package</button>
    <a href="{{ $package->exists ? route('photographer.packages.show', $package) : route('photographer.packages.index') }}" class="underline">Cancel</a>
</div>
