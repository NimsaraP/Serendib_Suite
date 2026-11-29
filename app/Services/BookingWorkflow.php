<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class BookingWorkflow
{
    public function create(User $client, Package $package, array $details): Booking
    {
        Gate::forUser($client)->authorize('create', Booking::class);

        return DB::transaction(function () use ($client, $package, $details) {
            $package = Package::available()->lockForUpdate()->findOrFail($package->id);

            return $client->clientBookings()->create([
                'event_date' => $details['event_date'], 'event_location' => $details['event_location'],
                'special_requirements' => $details['special_requirements'] ?? null,
                'photographer_id' => $package->photographer_id, 'studio_id' => $package->studio_id,
                'package_id' => $package->id, 'package_price' => $package->price,
                'booking_date' => today()->toDateString(), 'booking_status' => 'pending', 'event_status' => 'upcoming',
            ]);
        });
    }

    public function transition(User $user, Booking $booking, string $action): void
    {
        DB::transaction(function () use ($user, $booking, $action) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            Gate::forUser($user)->authorize($action === 'cancel' ? 'cancel' : 'manage', $booking);
            $allowed = match ($action) {
                'cancel' => $booking->canBeCancelled(),
                'accept', 'reject' => $booking->canBeDecided(),
                'complete' => $booking->canBeCompleted(),
                default => false,
            };
            if (! $allowed) {
                throw ValidationException::withMessages(['action' => 'This action is not permitted for the current booking status or event date.']);
            }
            [$status, $event] = match ($action) {
                'accept' => ['accepted', 'upcoming'], 'reject' => ['rejected', 'cancelled'],
                'cancel' => ['cancelled', 'cancelled'], 'complete' => ['accepted', 'completed'],
            };
            $booking->update(['booking_status' => $status, 'event_status' => $event]);
        });
    }
}
