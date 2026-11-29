<?php

namespace App\View\Components;

use App\Models\Invoice;
use Illuminate\View\Component;
use Illuminate\View\View;

class DashboardActivity extends Component
{
    public function render(): View
    {
        $user = auth()->user();
        $portal = $user->role;
        $query = $user->isPhotographer() ? $user->photographerBookings() : $user->clientBookings();
        $upcoming = (clone $query)->accepted()->where('event_status', 'upcoming')->whereDate('event_date', '>=', today());
        $summary = $user->isPhotographer()
            ? [
                'Total bookings' => [(clone $query)->count(), 'Across all event stages'],
                'Pending requests' => [(clone $query)->pending()->count(), 'Awaiting your response'],
                'Upcoming events' => [(clone $upcoming)->count(), 'Accepted future events'],
                'Outstanding invoices' => [Invoice::visibleTo($user)->where('payment_status', '!=', 'Paid')->count(), 'Awaiting client payment'],
            ]
            : [
                'Upcoming bookings' => [(clone $upcoming)->count(), 'Accepted upcoming events'],
                'Pending requests' => [(clone $query)->pending()->count(), 'Awaiting photographer acceptance'],
                'Completed events' => [(clone $query)->where('event_status', 'completed')->count(), 'Successfully completed'],
                'Outstanding invoices' => [Invoice::visibleTo($user)->where('payment_status', '!=', 'Paid')->count(), 'Payment not yet fully recorded'],
            ];
        $recent = (clone $query)->with('package', 'studio', 'client:id,full_name')->latest('id')->limit(5)->get();
        $scheduled = (clone $upcoming)->with('package')->orderBy('event_date')->limit(3)->get();
        $recentInvoices = Invoice::visibleTo($user)->latest('id')->limit(3)->get();

        return view('components.dashboard-activity', compact('summary', 'recent', 'scheduled', 'recentInvoices', 'portal'));
    }
}
