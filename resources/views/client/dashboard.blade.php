<x-dashboard-shell title="Client Dashboard">
    <x-dashboard-stats :stats="$stats" />
    @if ($stats['Bookings'] === 0)
        <p>You have no bookings yet.</p>
    @endif
    @if ($stats['Invoices'] === 0)
        <p>You have no invoices yet.</p>
    @endif
</x-dashboard-shell>
