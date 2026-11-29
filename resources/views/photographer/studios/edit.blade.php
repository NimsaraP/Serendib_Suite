<x-dashboard-shell title="Edit Studio">
    <x-ui.panel title="Studio Details" description="Keep your studio information and contact details up to date."><form method="POST" action="{{ route('photographer.studios.update', $studio) }}">@csrf @method('PUT') @include('photographer.studios._form')</form></x-ui.panel>
</x-dashboard-shell>
