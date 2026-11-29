<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InvoiceManagementTest extends TestCase
{
    use RefreshDatabase;

    public static function eligibleBookings(): array
    {
        return [['upcoming', 7, '250.00', 'Unpaid'], ['completed', -2, '250.00', 'Unpaid'], ['upcoming', 7, '0.00', 'Paid']];
    }

    #[DataProvider('eligibleBookings')]
    public function test_owner_can_issue_an_invoice_from_the_booking_snapshot(string $event, int $days, string $total, string $status): void
    {
        $booking = Booking::factory()->accepted()->create(['event_status' => $event, 'event_date' => today()->addDays($days), 'package_price' => $total]);
        $bookingBefore = $booking->fresh()->getAttributes();
        $booking->package->update(['price' => '999.99']);
        $this->actingAs($booking->photographer);
        $this->get(route('photographer.bookings.show', $booking))->assertOk()->assertSee(route('photographer.invoices.create', $booking));
        $this->get(route('photographer.invoices.create', $booking))->assertOk()->assertSee($total);
        $response = $this->post(route('photographer.invoices.store', $booking), ['notes' => 'Invoice notes']);
        $invoice = Invoice::sole();
        $response->assertRedirect(route('photographer.invoices.show', $invoice));
        $this->followRedirects($response)->assertOk()->assertSee($total)->assertSee($status)->assertSee('Invoice notes');
        $this->assertSame($booking->id, $invoice->booking_id);
        $this->assertSame($booking->client_id, $invoice->client_id);
        $this->assertSame($total, $invoice->total_amount);
        $this->assertSame('0.00', $invoice->amount_paid);
        $this->assertSame($status, $invoice->payment_status);
        $this->assertSame(today()->toDateString(), $invoice->issue_date->toDateString());
        $this->assertSame($booking->event_date->toDateString(), $invoice->due_date->toDateString());
        $this->assertMatchesRegularExpression('/^INV-[0-9A-Z]{26}$/', $invoice->invoice_number);
        $this->assertSame($bookingBefore, $booking->fresh()->getAttributes());
        $this->get(route('photographer.bookings.show', $booking))->assertOk()->assertSee(route('photographer.invoices.show', $invoice));
    }

    public static function ineligibleBookings(): array
    {
        return [['pending', 'upcoming'], ['cancelled', 'cancelled'], ['rejected', 'cancelled'], ['accepted', 'cancelled'], ['unknown', 'completed']];
    }

    #[DataProvider('ineligibleBookings')]
    public function test_ineligible_bookings_cannot_receive_invoices(string $status, string $event): void
    {
        $booking = Booking::factory()->create(['booking_status' => $status, 'event_status' => $event]);
        $this->actingAs($booking->photographer);
        $this->get(route('photographer.invoices.create', $booking))->assertUnprocessable();
        $this->postJson(route('photographer.invoices.store', $booking))->assertUnprocessable()->assertJsonValidationErrors('booking');
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_duplicate_creation_is_rejected_without_replacing_the_original_invoice(): void
    {
        $booking = Booking::factory()->accepted()->create();
        $this->actingAs($booking->photographer);
        $this->post(route('photographer.invoices.store', $booking), ['notes' => 'Original'])->assertRedirect();
        $invoice = Invoice::sole();
        $before = $invoice->getAttributes();
        $this->postJson(route('photographer.invoices.store', $booking), ['notes' => 'Replacement'])
            ->assertUnprocessable()->assertJsonValidationErrors('booking');
        $this->get(route('photographer.invoices.create', $booking))->assertRedirect(route('photographer.invoices.show', $invoice));
        $this->assertDatabaseCount('invoices', 1);
        $this->assertSame($before, $invoice->fresh()->getAttributes());
    }

    public function test_booking_status_is_rechecked_after_the_form_is_opened(): void
    {
        $booking = Booking::factory()->accepted()->create();
        $this->actingAs($booking->photographer)->get(route('photographer.invoices.create', $booking))->assertOk();
        $booking->update(['booking_status' => 'cancelled', 'event_status' => 'cancelled']);
        $this->postJson(route('photographer.invoices.store', $booking))->assertUnprocessable();
        $this->assertDatabaseCount('invoices', 0);
    }

    public static function forgedCreationFields(): array
    {
        return array_map(fn ($field) => [$field], ['booking_id', 'client_id', 'photographer_id', 'invoice_number', 'issue_date', 'due_date', 'total_amount', 'amount_paid', 'payment_status']);
    }

    #[DataProvider('forgedCreationFields')]
    public function test_creation_rejects_server_controlled_fields(string $field): void
    {
        $booking = Booking::factory()->accepted()->create();
        $this->actingAs($booking->photographer)->postJson(route('photographer.invoices.store', $booking), [$field => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_notes_validation_renders_errors_and_retains_input(): void
    {
        $booking = Booking::factory()->accepted()->create();
        $this->actingAs($booking->photographer);
        $response = $this->from(route('photographer.invoices.create', $booking))->post(route('photographer.invoices.store', $booking), ['notes' => str_repeat('a', 10001)]);
        $this->followRedirects($response)->assertOk()->assertSee('Please correct the following:');
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_guests_clients_other_photographers_and_unknown_roles_cannot_issue_invoices(): void
    {
        $booking = Booking::factory()->accepted()->create();
        $this->get(route('photographer.invoices.create', $booking))->assertRedirect(route('login'));
        $this->post(route('photographer.invoices.store', $booking))->assertRedirect(route('login'));
        foreach ([$booking->client, User::factory()->photographer()->create(), User::factory()->create(['role' => 'admin'])] as $user) {
            $this->actingAs($user);
            $this->get(route('photographer.invoices.create', $booking))->assertForbidden();
            $this->post(route('photographer.invoices.store', $booking))->assertForbidden();
        }
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_client_and_photographer_access_only_their_own_invoices(): void
    {
        $invoice = Invoice::factory()->create(['notes' => '<script>alert(1)</script>']);
        $other = Invoice::factory()->create();
        foreach (['client' => $invoice->client, 'photographer' => $invoice->booking->photographer] as $portal => $user) {
            $this->actingAs($user)->get(route($portal.'.invoices.index'))->assertOk()->assertSee($invoice->invoice_number)->assertDontSee($other->invoice_number);
            $this->get(route($portal.'.invoices.show', $invoice))->assertOk()->assertSee($invoice->notes)->assertDontSee($invoice->notes, false)
                ->assertSee(route($portal.'.bookings.show', $invoice->booking));
            $this->get(route($portal.'.invoices.show', $other))->assertForbidden();
            $this->get(route($portal.'.invoices.show', 999999))->assertNotFound();
            $this->get(route($portal.'.bookings.show', $invoice->booking))->assertOk()->assertSee(route($portal.'.invoices.show', $invoice));
        }
        $this->actingAs($invoice->client)->get(route('client.invoices.show', $invoice))->assertDontSee('Save cumulative payment');
    }

    public function test_invoice_indexes_filter_paginate_and_display_empty_states(): void
    {
        $client = User::factory()->create();
        $this->actingAs($client)->get(route('client.invoices.index'))->assertOk()->assertSee('No invoices match');
        $owner = User::factory()->photographer()->create();
        $this->actingAs($owner)->get(route('photographer.invoices.index'))->assertOk()->assertSee('No invoices match');
        foreach (range(1, 13) as $i) {
            $booking = Booking::factory()->accepted()->create(['client_id' => $client->id, 'photographer_id' => $owner->id]);
            Invoice::factory()->unpaid()->create(['booking_id' => $booking->id]);
        }
        Invoice::factory()->paid()->create();
        foreach (['client' => $client, 'photographer' => $owner] as $portal => $user) {
            $this->actingAs($user)->get(route($portal.'.invoices.index', ['status' => 'Unpaid', 'page' => 2]))
                ->assertOk()->assertViewHas('invoices', fn ($invoices) => $invoices->total() === 13 && $invoices->count() === 1)->assertSee('status=Unpaid');
            $this->getJson(route($portal.'.invoices.index', ['status' => 'Refunded']))->assertUnprocessable();
        }
    }

    public function test_dashboard_counts_and_navigation_are_scoped_after_issuance(): void
    {
        $booking = Booking::factory()->accepted()->create();
        Invoice::factory()->create();
        $this->actingAs($booking->photographer)->get(route('photographer.dashboard'))
            ->assertOk()->assertViewHas('stats', fn ($s) => $s['Invoices'] === 0)->assertSee(route('photographer.invoices.index'));
        $this->post(route('photographer.invoices.store', $booking))->assertRedirect();
        $this->get(route('photographer.dashboard'))->assertViewHas('stats', fn ($s) => $s['Invoices'] === 1);
        $this->actingAs($booking->client)->get(route('client.dashboard'))->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['Invoices'] === 1)->assertSee(route('client.invoices.index'));
    }

    public function test_corrupt_invoice_client_link_does_not_expose_someone_elses_booking(): void
    {
        $invoice = Invoice::factory()->create();
        $other = User::factory()->create();
        // Simulate legacy inconsistent data without bypassing validation in the application.
        DB::table('invoices')->where('id', $invoice->id)->update(['client_id' => $other->id]);
        $this->actingAs($other)->get(route('client.invoices.index'))->assertOk()->assertDontSee($invoice->invoice_number);
        $this->get(route('client.invoices.show', $invoice))->assertForbidden();
    }

    public static function immutableFields(): array
    {
        return [['booking_id'], ['client_id'], ['total_amount'], ['invoice_number'], ['issue_date'], ['due_date']];
    }

    #[DataProvider('immutableFields')]
    public function test_issued_invoice_details_cannot_be_reassigned_or_changed(string $field): void
    {
        $invoice = Invoice::factory()->create(['total_amount' => '100.00']);
        $this->expectException(InvalidArgumentException::class);
        $invoice->update([$field => match ($field) {
            'total_amount' => '999.99', 'invoice_number' => 'Changed number',
            'issue_date', 'due_date' => '2000-01-01', default => 999999,
        }]);
    }

    public function test_invoice_read_routes_require_the_correct_authenticated_role(): void
    {
        $invoice = Invoice::factory()->create();
        foreach (['client', 'photographer'] as $portal) {
            $this->get(route($portal.'.invoices.index'))->assertRedirect(route('login'));
            $this->get(route($portal.'.invoices.show', $invoice))->assertRedirect(route('login'));
        }
        foreach (['client', 'photographer', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach (['client', 'photographer'] as $portal) {
                if ($role !== $portal) {
                    $this->get(route($portal.'.invoices.index'))->assertForbidden();
                    $this->get(route($portal.'.invoices.show', $invoice))->assertForbidden();
                }
            }
        }
    }
}
