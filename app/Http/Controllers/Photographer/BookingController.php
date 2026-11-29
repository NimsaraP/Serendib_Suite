<?php

namespace App\Http\Controllers\Photographer;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingIndexRequest;
use App\Http\Requests\BookingTransitionRequest;
use App\Models\Booking;
use App\Services\BookingWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(BookingIndexRequest $request): View
    {
        $query = $request->user()->photographerBookings()->with('package', 'client:id,full_name')->search($request->validated('q'), true);
        foreach (['status' => 'booking_status', 'event_status' => 'event_status'] as $key => $column) {
            if ($request->filled($key)) {
                $query->where($column, $request->validated($key));
            }
        }

        return view('bookings.index', ['bookings' => $query->latest('id')->paginate(12)->withQueryString(), 'portal' => 'photographer']);
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);
        $booking->load('package', 'studio', 'client:id,full_name,email,phone,address');

        return view('bookings.show', ['booking' => $booking, 'portal' => 'photographer']);
    }

    public function update(BookingTransitionRequest $request, Booking $booking, BookingWorkflow $workflow): RedirectResponse
    {
        $workflow->transition($request->user(), $booking, $request->validated('action'));

        return to_route('photographer.bookings.show', $booking)->with('status', 'Booking updated.');
    }
}
