<?php

namespace Tests\Feature\Client;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingCreationTest extends TestCase
{
    use RefreshDatabase;

    private function details(array $overrides = []): array
    {
        return array_replace(['event_date' => today()->addWeek()->toDateString(), 'event_location' => 'Galle Fort', 'special_requirements' => 'Outdoor portraits'], $overrides);
    }

    public function test_client_can_book_and_price_and_ownership_are_derived_on_the_server(): void
    {
        $studio = Studio::factory()->create();
        $package = Package::factory()->create(['studio_id' => $studio->id, 'photographer_id' => $studio->photographer_id, 'price' => '125.50']);
        $client = User::factory()->create();
        $this->actingAs($client)->get(route('client.bookings.create', $package))->assertOk()->assertSee('125.50');
        // A price change after opening the form is reflected by the fresh, locked lookup.
        $package->update(['price' => '200.00']);
        $response = $this->post(route('client.bookings.store', $package), $this->details());
        $booking = Booking::sole();
        $response->assertRedirect(route('client.bookings.show', $booking));
        $this->followRedirects($response)->assertOk()->assertSee('200.00');
        $this->assertSame($client->id, $booking->client_id);
        $this->assertSame($package->photographer_id, $booking->photographer_id);
        $this->assertSame($studio->id, $booking->studio_id);
        $this->assertSame('pending', $booking->booking_status);
        $this->assertSame('upcoming', $booking->event_status);
        $this->assertSame(today()->toDateString(), $booking->booking_date->toDateString());
        $package->update(['price' => '400.00', 'is_active' => false]);
        $this->assertSame('200.00', $booking->fresh()->package_price);
        $this->get(route('client.bookings.show', $booking))->assertOk()->assertSee('200.00');
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_historical_standalone_package_cannot_receive_new_bookings(): void
    {
        $package = Package::factory()->create(['studio_id' => null]);
        $this->actingAs(User::factory()->create())->get(route('client.bookings.create', $package))->assertNotFound();
        $this->post(route('client.bookings.store', $package), $this->details(['special_requirements' => null]))->assertNotFound();
        $this->assertDatabaseCount('bookings', 0);
        $this->assertNull($package->fresh()->studio_id);
    }

    public static function forgedFields(): array
    {
        return array_map(fn ($key) => [$key], ['client_id', 'photographer_id', 'studio_id', 'package_id', 'package_price', 'price', 'booking_date', 'booking_status', 'event_status']);
    }

    #[DataProvider('forgedFields')]
    public function test_forged_server_controlled_fields_are_rejected(string $field): void
    {
        $package = Package::factory()->create();
        $this->actingAs(User::factory()->create())->postJson(route('client.bookings.store', $package), $this->details([$field => '1']))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('bookings', 0);
    }

    public static function invalidDetails(): array
    {
        return [
            ['event_date', '2000-01-01'], ['event_date', 'today'], ['event_date', '2026-02-30'],
            ['event_date', ''], ['event_location', ''], ['event_location', str_repeat('x', 256)],
            ['special_requirements', str_repeat('x', 10001)],
        ];
    }

    #[DataProvider('invalidDetails')]
    public function test_invalid_booking_details_are_rejected(string $field, mixed $value): void
    {
        $package = Package::factory()->create();
        $this->actingAs(User::factory()->create())->postJson(route('client.bookings.store', $package), $this->details([$field => $value]))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_today_is_not_a_permitted_event_date_and_validation_renders_old_input(): void
    {
        $package = Package::factory()->create();
        $this->actingAs(User::factory()->create());
        $response = $this->from(route('client.bookings.create', $package))->post(route('client.bookings.store', $package), $this->details(['event_date' => today()->toDateString()]));
        $this->followRedirects($response)->assertOk()->assertSee('Galle Fort')->assertSee('Please correct the following:');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_deactivation_after_opening_the_form_prevents_booking(): void
    {
        $package = Package::factory()->create();
        $this->actingAs(User::factory()->create())->get(route('client.bookings.create', $package))->assertOk();
        $package->update(['is_active' => false]);
        $this->get(route('client.bookings.create', $package))->assertNotFound();
        $this->post(route('client.bookings.store', $package), $this->details())->assertNotFound();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_inconsistent_package_ownership_is_not_bookable(): void
    {
        $package = Package::factory()->create(['studio_id' => Studio::factory()->create()->id]);
        $this->actingAs(User::factory()->create())->post(route('client.bookings.store', $package), $this->details())->assertNotFound();
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_guests_and_other_roles_cannot_create_client_bookings(): void
    {
        $package = Package::factory()->create();
        $this->get(route('client.bookings.create', $package))->assertRedirect(route('login'));
        $this->post(route('client.bookings.store', $package), $this->details())->assertRedirect(route('login'));
        foreach (['photographer', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('client.bookings.create', $package))->assertForbidden();
            $this->post(route('client.bookings.store', $package), $this->details())->assertForbidden();
        }
        $this->assertDatabaseCount('bookings', 0);
    }
}
