<div class="form-grid">
    <x-form-field name="studio_name" label="Studio name" :value="$studio->studio_name" required maxlength="255" />
    <x-form-field name="location" label="Location / studio address" :value="$studio->location" required maxlength="255" />
    <x-form-field name="contact_email" label="Contact email" type="email" :value="$studio->contact_email" required maxlength="255" />
    <x-form-field name="contact_phone" label="Contact phone (optional)" type="tel" :value="$studio->contact_phone" maxlength="20" />
    <div class="wide"><x-form-field name="description" label="Short studio description (optional)" type="textarea" :value="$studio->description" rows="5" maxlength="10000" /></div>
</div>
<div class="form-footer"><button type="submit" class="btn btn-primary">Save studio</button><a href="{{ $studio->exists ? route('photographer.studios.show', $studio) : route('photographer.studios.index') }}" class="btn btn-secondary">Cancel</a></div>
