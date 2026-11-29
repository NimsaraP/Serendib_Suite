@php
    $studioSelection = old('studio_id', $package->studio_id);
    $studioSelection = is_scalar($studioSelection) || $studioSelection === null ? (string) $studioSelection : (string) $package->studio_id;
    $activeSelection = old('is_active', (int) $package->is_active);
    $activeSelection = is_bool($activeSelection) ? (int) $activeSelection : $activeSelection;
    $activeSelection = is_scalar($activeSelection) || $activeSelection === null ? (string) $activeSelection : (string) (int) $package->is_active;
@endphp
@if ($studios->isEmpty())<p class="notice notice-warm">Create a studio before saving a package. <a class="underline" href="{{ route('photographer.studios.create') }}">Create studio</a></p>@endif
<div class="form-grid">
    <x-form-field name="package_name" label="Package name" :value="$package->package_name" required maxlength="255" />
    <div class="form-field"><label for="studio_id">Studio</label><select id="studio_id" name="studio_id" required @if ($errors->has('studio_id')) aria-invalid="true" aria-describedby="studio-error" @endif><option value="" @selected($studioSelection === '')>Select an owned studio</option>@foreach ($studios as $studio)<option value="{{ $studio->id }}" @selected($studioSelection === (string) $studio->id)>{{ $studio->studio_name }}</option>@endforeach</select>@error('studio_id')<p id="studio-error" class="field-error">{{ $message }}</p>@enderror</div>
    <div class="wide"><x-form-field name="description" label="Description (optional)" type="textarea" :value="$package->description" rows="4" maxlength="10000" /></div>
    <x-form-field name="duration_hours" label="Duration (hours)" type="number" :value="$package->duration_hours" min="0.1" max="999.9" step="0.1" required />
    <x-form-field name="price" label="Price (LKR)" type="number" :value="$package->price" min="0" max="99999999.99" step="0.01" required />
    <div class="form-field"><label for="is_active">Availability</label><select id="is_active" name="is_active" required><option value="1" @selected($activeSelection === '1')>Active</option><option value="0" @selected($activeSelection === '0')>Inactive</option></select><p class="field-help">Active packages are available for new booking requests.</p>@error('is_active')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="wide"><x-form-field name="items_text" label="Included items" type="textarea" :value="$package->items->pluck('item_name')->implode(PHP_EOL)" rows="6" maxlength="13000" aria-describedby="items-help" required /><p id="items-help" class="field-help">Enter one item per line. Include 1–50 distinct items, up to 255 characters each.</p>@error('items')<p class="field-error">{{ $message }}</p>@enderror</div>
</div>
<div class="form-footer"><button type="submit" class="btn btn-primary">Save package</button><a href="{{ $package->exists ? route('photographer.packages.show', $package) : route('photographer.packages.index') }}" class="btn btn-secondary">Cancel</a></div>
