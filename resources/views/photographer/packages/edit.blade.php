<x-dashboard-shell title="Edit Package">
    <form method="POST" action="{{ route('photographer.packages.update', $package) }}">
        @csrf
        @method('PUT')
        @include('photographer.packages._form')
    </form>
</x-dashboard-shell>
