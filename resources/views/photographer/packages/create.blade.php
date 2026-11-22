<x-dashboard-shell title="Create Package">
    <form method="POST" action="{{ route('photographer.packages.store') }}">
        @csrf
        @include('photographer.packages._form')
    </form>
</x-dashboard-shell>
