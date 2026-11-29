@props(['booking', 'client'])
<div class="detail-section">
    <h2 class="mb-6">Client and service provider</h2>
    <dl class="detail-grid">
        <div><dt>Billed client (current profile)</dt><dd>{{ $client?->full_name ?? 'Client unavailable' }}</dd></div>
        <div><dt>Client email</dt><dd>{{ $client?->email ?? 'Not provided' }}</dd></div>
        <div><dt>Client phone</dt><dd>{{ $client?->phone ?: 'Not provided' }}</dd></div>
        <div><dt>Client address</dt><dd class="whitespace-pre-line">{{ $client?->address ?: 'Not provided' }}</dd></div>
        <div><dt>Studio</dt><dd>{{ $booking?->studio?->studio_name ?? 'No studio assigned (historical booking)' }}</dd></div>
        <div><dt>Photographer</dt><dd>{{ $booking?->photographer?->full_name ?? 'Photographer unavailable' }}</dd></div>
        <div><dt>Studio email</dt><dd>{{ $booking?->studio?->contact_email ?: 'Not provided' }}</dd></div>
        <div><dt>Studio phone</dt><dd>{{ $booking?->studio?->contact_phone ?: 'Not provided' }}</dd></div>
    </dl>
    <p class="field-help mt-5">Names, package details and contact information reflect current profiles and catalogue records. The invoice number, booking reference, amounts and dates are the recorded invoice data.</p>
</div>
