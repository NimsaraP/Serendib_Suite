<x-dashboard-shell title="Create Studio">
    <form method="POST" action="{{ route('photographer.studios.store') }}">
        @csrf
        @include('photographer.studios._form')
    </form>
</x-dashboard-shell>
