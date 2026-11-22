<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function client(Request $request): View
    {
        return view('client.dashboard', ['stats' => [
            'Bookings' => $request->user()->clientBookings()->count(),
            'Pending bookings' => $request->user()->clientBookings()->pending()->count(),
            'Invoices' => $request->user()->clientInvoices()->count(),
        ]]);
    }

    public function photographer(Request $request): View
    {
        return view('photographer.dashboard', ['stats' => [
            'Studios' => $request->user()->studios()->count(),
            'Packages' => $request->user()->packages()->count(),
            'Active packages' => $request->user()->packages()->active()->count(),
            'Bookings' => $request->user()->photographerBookings()->count(),
            'Pending bookings' => $request->user()->photographerBookings()->pending()->count(),
            'Invoices' => Invoice::whereHas('booking', fn ($query) => $query->where('photographer_id', $request->user()->id))->count(),
        ]]);
    }
}
