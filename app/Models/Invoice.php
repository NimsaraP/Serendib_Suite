<?php

namespace App\Models;

use App\Support\DecimalAmount;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'client_id',
        'invoice_number',
        'issue_date',
        'due_date',
        'total_amount',
        'amount_paid',
        'payment_status',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issue_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
        ];
    }

    /**
     * Model boot lifecycle checks for business validation.
     */
    protected static function booted(): void
    {
        static::saving(function (Invoice $invoice) {
            if ($invoice->exists && $invoice->isDirty(['booking_id', 'client_id', 'invoice_number', 'total_amount', 'issue_date', 'due_date'])) {
                throw new InvalidArgumentException('Issued invoice details cannot be changed or reassigned.');
            }

            $invoice->amount_paid ??= '0.00';
            $paid = DecimalAmount::cents((string) $invoice->amount_paid);
            $total = DecimalAmount::cents((string) ($invoice->total_amount ?? '0.00'));
            if ($paid > $total) {
                throw new InvalidArgumentException('Amount paid cannot exceed total amount.');
            }
            if ($invoice->exists && $paid < DecimalAmount::cents((string) $invoice->getRawOriginal('amount_paid'))) {
                throw new InvalidArgumentException('The cumulative amount paid cannot decrease.');
            }

            $invoice->payment_status = match (true) {
                $paid === $total => 'Paid',
                $paid === 0 => 'Unpaid',
                default => 'Partially Paid',
            };

            if ($invoice->booking_id) {
                $booking = $invoice->relationLoaded('booking')
                    ? $invoice->booking
                    : Booking::find($invoice->booking_id);

                if ($booking && (int) $invoice->client_id !== (int) $booking->client_id) {
                    throw new InvalidArgumentException('Invoice client must match the booking client.');
                }
            }
        });
    }

    /**
     * Get the booking associated with the invoice.
     */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    /**
     * Get the client to whom the invoice is billed.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /**
     * Balance due accessor: total_amount - amount_paid.
     */
    protected function balanceDue(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $balance = max(0, DecimalAmount::cents($this->total_amount) - DecimalAmount::cents($this->amount_paid));

                return DecimalAmount::format($balance);
            }
        );
    }

    /**
     * Scope a query to only include unpaid invoices.
     */
    public function scopeUnpaid(Builder $query): void
    {
        $query->where('payment_status', 'Unpaid');
    }

    /**
     * Scope a query to only include partially paid invoices.
     */
    public function scopePartiallyPaid(Builder $query): void
    {
        $query->where('payment_status', 'Partially Paid');
    }

    /**
     * Scope a query to only include fully paid invoices.
     */
    public function scopePaid(Builder $query): void
    {
        $query->where('payment_status', 'Paid');
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('booking', function (Builder $booking) use ($user) {
            $booking->whereColumn('bookings.client_id', 'invoices.client_id');
            if ($user->isPhotographer()) {
                $booking->where('photographer_id', $user->id);
            } elseif ($user->isClient()) {
                $booking->where('client_id', $user->id);
            } else {
                $booking->whereRaw('1 = 0');
            }
        });
    }

    public function scopeSearch(Builder $query, ?string $search, bool $includeClient = false): void
    {
        if ($search === null || trim($search) === '') {
            return;
        }
        $term = '%'.trim($search).'%';
        $reference = preg_match('/^(?:booking\s*)?#?\s*(\d+)$/i', trim($search), $matches) ? $matches[1] : null;
        $query->where(function (Builder $match) use ($term, $reference, $includeClient) {
            $match->where('invoice_number', 'like', $term)
                ->orWhereHas('booking.package', fn (Builder $package) => $package->where('package_name', 'like', $term));
            if ($reference !== null) {
                $match->orWhere('invoices.id', $reference)->orWhere('booking_id', $reference);
            }
            if ($includeClient) {
                $match->orWhereHas('client', fn (Builder $client) => $client->where('full_name', 'like', $term));
            }
        });
    }
}
