<x-dashboard-shell title="Edit Studio">
    <form method="POST" action="{{ route('photographer.studios.update', $studio) }}">
        @csrf
        @method('PUT')
        @include('photographer.studios._form')
    </form>
</x-dashboard-shell>
