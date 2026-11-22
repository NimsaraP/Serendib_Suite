<div class="grid gap-5 sm:grid-cols-2">
    <x-form-field name="studio_name" label="Studio name" :value="$studio->studio_name" required maxlength="255" />
    <x-form-field name="location" label="Location" :value="$studio->location" required maxlength="255" />
    <x-form-field name="contact_email" label="Contact email" type="email" :value="$studio->contact_email" required maxlength="255" />
    <x-form-field name="contact_phone" label="Contact phone (optional)" type="tel" :value="$studio->contact_phone" maxlength="20" />
    <div class="sm:col-span-2">
        <x-form-field name="description" label="Description (optional)" type="textarea" :value="$studio->description" rows="5" maxlength="10000" />
    </div>
</div>
<div class="mt-6 flex flex-wrap items-center gap-4">
    <button type="submit" class="rounded-lg bg-brand-dark px-4 py-2 text-white">Save studio</button>
    <a href="{{ $studio->exists ? route('photographer.studios.show', $studio) : route('photographer.studios.index') }}" class="underline">Cancel</a>
</div>
