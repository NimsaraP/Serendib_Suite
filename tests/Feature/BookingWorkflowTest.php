<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_cancel_a_future_pending_request(): void
    {
        $booking = Booking::factory()->create();
        $this->actingAs($booking->client)->get(route('client.bookings.show', $booking))->assertOk()->assertSee('Cancel booking request');
        $response = $this->patch(route('client.bookings.cancel', $booking));
        $this->followRedirects($response)->assertOk()->assertSee('Cancelled')->assertDontSee('Cancel booking request');
        $this->assertSame('cancelled', $booking->fresh()->booking_status);
        $this->assertSame('cancelled', $booking->fresh()->event_status);
    }

    public static function decisions(): array
    {
        return [['accept', 'accepted', 'upcoming'], ['reject', 'rejected', 'cancelled']];
    }

    #[DataProvider('decisions')]
    public function test_assigned_photographer_can_decide_pending_requests(string $action, string $status, string $event): void
    {
        $booking = Booking::factory()->create();
        $this->actingAs($booking->photographer)->get(route('photographer.bookings.show', $booking))->assertOk()
            ->assertSee('Accept request')->assertSee('Reject request')->assertSee($booking->client->full_name)
            ->assertSee($booking->client->email);
        $response = $this->patch(route('photographer.bookings.update', $booking), ['action' => $action]);
        $this->followRedirects($response)->assertOk()->assertSee(ucfirst($status))->assertDontSee('Accept request');
        $this->assertSame($status, $booking->fresh()->booking_status);
        $this->assertSame($event, $booking->fresh()->event_status);
        $this->assertDatabaseCount('invoices', 0);
    }

    public static function completionDates(): array
    {
        return [['yesterday'], ['today']];
    }

    #[DataProvider('completionDates')]
    public function test_accepted_events_can_be_completed_on_or_after_event_date(string $date): void
    {
        $booking = Booking::factory()->accepted()->create(['event_date' => $date === 'today' ? today() : today()->subDay()]);
        $this->actingAs($booking->photographer)->get(route('photographer.bookings.show', $booking))->assertOk()->assertSee('Mark event completed');
        $response = $this->patch(route('photographer.bookings.update', $booking), ['action' => 'complete']);
        $this->followRedirects($response)->assertOk()->assertSee('Completed')->assertDontSee('Mark event completed');
        $this->assertSame('accepted', $booking->fresh()->booking_status);
        $this->assertSame('completed', $booking->fresh()->event_status);
    }

    public static function invalidCancellations(): array
    {
        return [
            ['accepted', 'upcoming', 2], ['rejected', 'cancelled', 2], ['cancelled', 'cancelled', 2],
            ['accepted', 'completed', -1], ['pending', 'upcoming', 0], ['pending', 'upcoming', -1],
            ['pending', 'completed', 2], ['unknown', 'upcoming', 2],
        ];
    }

    #[DataProvider('invalidCancellations')]
    public function test_cancellation_rejects_invalid_states_and_dates(string $status, string $event, int $days): void
    {
        $booking = Booking::factory()->create(['booking_status' => $status, 'event_status' => $event, 'event_date' => today()->addDays($days)]);
        $before = $booking->fresh()->getAttributes();
        $this->actingAs($booking->client)->patchJson(route('client.bookings.cancel', $booking))
            ->assertUnprocessable()->assertJsonValidationErrors('action');
        $this->assertSame($before, $booking->fresh()->getAttributes());
    }

    public static function invalidDecisions(): array
    {
        return [
            ['accepted', 'upcoming', 2, 'accept'], ['accepted', 'upcoming', 2, 'reject'],
            ['rejected', 'cancelled', 2, 'accept'], ['cancelled', 'cancelled', 2, 'accept'],
            ['accepted', 'completed', -1, 'accept'], ['accepted', 'completed', -1, 'complete'],
            ['pending', 'upcoming', 2, 'complete'], ['accepted', 'upcoming', 2, 'complete'],
            ['pending', 'upcoming', 0, 'accept'], ['pending', 'upcoming', -1, 'reject'],
            ['pending', 'completed', 2, 'accept'], ['unknown', 'upcoming', 2, 'accept'],
            ['pending', 'upcoming', 2, 'cancel'], ['pending', 'upcoming', 2, 'arbitrary'],
        ];
    }

    #[DataProvider('invalidDecisions')]
    public function test_invalid_photographer_actions_are_rejected_without_changes(string $status, string $event, int $days, string $action): void
    {
        $booking = Booking::factory()->create(['booking_status' => $status, 'event_status' => $event, 'event_date' => today()->addDays($days)]);
        $before = $booking->fresh()->getAttributes();
        $this->actingAs($booking->photographer)->patchJson(route('photographer.bookings.update', $booking), ['action' => $action])
            ->assertUnprocessable()->assertJsonValidationErrors('action');
        $this->assertSame($before, $booking->fresh()->getAttributes());
    }

    public function test_stale_and_forged_actions_do_not_overwrite_a_decision(): void
    {
        $booking = Booking::factory()->create();
        $this->actingAs($booking->photographer);
        $this->patchJson(route('photographer.bookings.update', $booking), ['action' => 'accept', 'package_price' => '1.00'])
            ->assertUnprocessable()->assertJsonValidationErrors('package_price');
        $this->patch(route('photographer.bookings.update', $booking), ['action' => 'accept'])->assertRedirect();
        $this->patchJson(route('photographer.bookings.update', $booking), ['action' => 'reject'])->assertUnprocessable();
        $this->actingAs($booking->client)->patchJson(route('client.bookings.cancel', $booking))->assertUnprocessable();
        $this->assertSame('accepted', $booking->fresh()->booking_status);
    }

    public function test_other_clients_and_photographers_cannot_access_bookings(): void
    {
        $booking = Booking::factory()->create();
        $this->actingAs(User::factory()->create());
        $this->get(route('client.bookings.show', $booking))->assertForbidden();
        $this->patch(route('client.bookings.cancel', $booking))->assertForbidden();
        $this->actingAs(User::factory()->photographer()->create());
        $this->get(route('photographer.bookings.show', $booking))->assertForbidden();
        $this->patch(route('photographer.bookings.update', $booking), ['action' => 'accept'])->assertForbidden();
        $this->assertSame('pending', $booking->fresh()->booking_status);
    }

    public function test_guests_opposite_roles_and_unknown_roles_cannot_use_wrong_portal(): void
    {
        $booking = Booking::factory()->create();
        $actions = [
            ['GET', route('client.bookings.index')], ['GET', route('client.bookings.show', $booking)],
            ['PATCH', route('client.bookings.cancel', $booking)], ['GET', route('photographer.bookings.index')],
            ['GET', route('photographer.bookings.show', $booking)], ['PATCH', route('photographer.bookings.update', $booking)],
        ];
        foreach ($actions as [$method, $url]) {
            $this->call($method, $url, ['action' => 'accept'])->assertRedirect(route('login'));
        }
        $this->actingAs($booking->client);
        foreach (array_slice($actions, 3) as [$method, $url]) {
            $this->call($method, $url, ['action' => 'accept'])->assertForbidden();
        }
        $this->actingAs($booking->photographer);
        foreach (array_slice($actions, 0, 3) as [$method, $url]) {
            $this->call($method, $url)->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach ($actions as [$method, $url]) {
            $this->call($method, $url, ['action' => 'accept'])->assertForbidden();
        }
    }

    public function test_lists_pagination_filters_privacy_and_empty_states(): void
    {
        $booking = Booking::factory()->create(['special_requirements' => '<script>alert(1)</script>']);
        $this->actingAs(User::factory()->create())->get(route('client.bookings.index'))->assertOk()->assertSee('No bookings match');
        $this->actingAs($booking->client)->get(route('client.bookings.show', $booking))
            ->assertOk()->assertSee($booking->special_requirements)->assertDontSee($booking->special_requirements, false)
            ->assertDontSee($booking->photographer->email);
        Booking::factory()->count(12)->create(['client_id' => $booking->client_id, 'package_id' => $booking->package_id]);
        Booking::factory()->create();
        $this->get(route('client.bookings.index', ['status' => 'pending', 'page' => 2]))
            ->assertOk()->assertViewHas('bookings', fn ($b) => $b->total() === 13 && $b->count() === 1)->assertSee('status=pending');
        $this->actingAs($booking->photographer)->get(route('photographer.bookings.index', ['event_status' => 'upcoming']))
            ->assertOk()->assertViewHas('bookings', fn ($b) => $b->total() === 13);
        $this->getJson(route('photographer.bookings.index', ['status' => 'unknown']))->assertUnprocessable();
        $this->actingAs($booking->client)->getJson(route('client.bookings.index', ['event_status' => 'unknown']))->assertUnprocessable();
        $this->get(route('client.bookings.show', 999999))->assertNotFound();
    }

    public function test_dashboard_counts_and_links_follow_booking_workflow(): void
    {
        $booking = Booking::factory()->create();
        Booking::factory()->create();
        $this->actingAs($booking->client)->get(route('client.dashboard'))->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['Bookings'] === 1 && $s['Pending bookings'] === 1)
            ->assertSee(route('client.studios.index'))->assertSee(route('client.packages.index'))->assertSee(route('client.bookings.index'));
        $this->actingAs($booking->photographer)->get(route('photographer.dashboard'))->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['Bookings'] === 1 && $s['Pending bookings'] === 1)
            ->assertSee(route('photographer.bookings.index'));
        $this->patch(route('photographer.bookings.update', $booking), ['action' => 'reject'])->assertRedirect();
        $this->get(route('photographer.dashboard'))->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['Bookings'] === 1 && $s['Pending bookings'] === 0);
        $this->actingAs($booking->client)->get(route('client.dashboard'))->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['Bookings'] === 1 && $s['Pending bookings'] === 0);
    }
}
