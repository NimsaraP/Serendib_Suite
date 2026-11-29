<x-dashboard-shell :title="$studio->studio_name">
    <div class="page-actions"><a class="btn btn-secondary" href="{{ route('photographer.studios.index') }}">All studios</a><a class="btn btn-primary" href="{{ route('photographer.studios.edit', $studio) }}">Edit studio</a></div>
    <x-ui.panel title="Studio Details" description="Your studio information and public contact details.">
        <dl class="detail-grid">
            <div><dt>Studio name</dt><dd>{{ $studio->studio_name }}</dd></div>
            <div><dt>Photographer</dt><dd>{{ auth()->user()->full_name }}</dd></div>
            <div><dt>Location</dt><dd>{{ $studio->location }}</dd></div>
            <div><dt>Contact email</dt><dd>{{ $studio->contact_email }}</dd></div>
            <div><dt>Contact phone</dt><dd>{{ $studio->contact_phone ?: 'Not provided' }}</dd></div>
            <div class="wide"><dt>Description</dt><dd class="whitespace-pre-line">{{ $studio->description ?: 'No description provided.' }}</dd></div>
        </dl>
    </x-ui.panel>
</x-dashboard-shell>
