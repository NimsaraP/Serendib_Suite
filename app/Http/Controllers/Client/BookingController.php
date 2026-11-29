<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingIndexRequest;
use App\Http\Requests\BookingTransitionRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Package;
use App\Services\BookingWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(BookingIndexRequest $request): View
    {
        $query = $request->user()->clientBookings()->with('package')->search($request->validated('q'));
        foreach (['status' => 'booking_status', 'event_status' => 'event_status'] as $key => $column) {
            if ($request->filled($key)) {
                $query->where($column, $request->validated($key));
            }
        }

        return view('bookings.index', ['bookings' => $query->latest('id')->paginate(12)->withQueryString(), 'portal' => 'client']);
    }

    public function create(Package $package): View
    {
        Gate::authorize('create', Booking::class);
        $package = Package::available()->with('studio')->findOrFail($package->id);

        return view('client.bookings.create', compact('package'));
    }

    public function store(StoreBookingRequest $request, Package $package, BookingWorkflow $workflow): RedirectResponse
    {
        $booking = $workflow->create($request->user(), $package, $request->validated());

        return to_route('client.bookings.show', $booking)->with('status', 'Booking request submitted.');
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);
        $booking->load('package', 'studio');

        return view('bookings.show', ['booking' => $booking, 'portal' => 'client']);
    }

    public function cancel(BookingTransitionRequest $request, Booking $booking, BookingWorkflow $workflow): RedirectResponse
    {
        $workflow->transition($request->user(), $booking, 'cancel');

        return to_route('client.bookings.show', $booking)->with('status', 'Booking request cancelled.');
    }
}
