<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isClient() || $user->isPhotographer();
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return Invoice::visibleTo($user)->whereKey($invoice->id)->exists();
    }

    public function create(User $user, Booking $booking): bool
    {
        return $user->isPhotographer() && (int) $booking->photographer_id === (int) $user->id;
    }

    public function updatePayment(User $user, Invoice $invoice): bool
    {
        return $user->isPhotographer() && $this->view($user, $invoice);
    }
}
