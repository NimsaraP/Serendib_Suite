<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isClient() || $user->isPhotographer();
    }

    public function create(User $user): bool
    {
        return $user->isClient();
    }

    public function view(User $user, Booking $booking): bool
    {
        return ($user->isClient() && (int) $booking->client_id === (int) $user->id)
            || $this->manage($user, $booking);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $user->isClient() && (int) $booking->client_id === (int) $user->id;
    }

    public function manage(User $user, Booking $booking): bool
    {
        return $user->isPhotographer() && (int) $booking->photographer_id === (int) $user->id;
    }
}
