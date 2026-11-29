<x-dashboard-shell title="Create Studio">
    <x-ui.panel title="Studio Details" description="Add your studio information and public contact details."><form method="POST" action="{{ route('photographer.studios.store') }}">@csrf @include('photographer.studios._form')</form></x-ui.panel>
</x-dashboard-shell>
