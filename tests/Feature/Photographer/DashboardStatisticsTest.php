<?php

namespace Tests\Feature\Photographer;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_photographer_statistics_are_scoped_to_the_authenticated_owner(): void
    {
        $owner = User::factory()->photographer()->create();
        $studio = Studio::factory()->create(['photographer_id' => $owner->id]);
        $package = Package::factory()->create(['photographer_id' => $owner->id, 'studio_id' => $studio->id]);
        Package::factory()->inactive()->create(['photographer_id' => $owner->id, 'studio_id' => $studio->id]);
        Booking::factory()->create(['package_id' => $package->id]);
        $booking = Booking::factory()->accepted()->create(['package_id' => $package->id]);
        Invoice::factory()->create(['booking_id' => $booking->id]);
        Studio::factory()->create();
        Invoice::factory()->create();

        $page = $this->actingAs($owner)->get(route('photographer.dashboard'))->assertOk()->assertViewHas('stats', [
            'Studios' => 1, 'Packages' => 2, 'Active packages' => 1,
            'Bookings' => 2, 'Pending bookings' => 1, 'Invoices' => 1,
        ]);
        foreach (['studios.index', 'studios.create', 'packages.index', 'packages.create'] as $route) {
            $page->assertSee(route('photographer.'.$route));
            $this->get(route('photographer.'.$route))->assertOk();
        }
    }

    public function test_client_statistics_are_scoped_and_do_not_offer_photographer_navigation(): void
    {
        $client = User::factory()->create();
        Booking::factory()->create(['client_id' => $client->id]);
        $booking = Booking::factory()->accepted()->create(['client_id' => $client->id]);
        Invoice::factory()->create(['booking_id' => $booking->id]);
        Invoice::factory()->create();

        $this->actingAs($client)->get(route('client.dashboard'))->assertOk()->assertViewHas('stats', [
            'Bookings' => 2, 'Pending bookings' => 1, 'Invoices' => 1,
        ])->assertDontSee(route('photographer.studios.index'))->assertDontSee(route('photographer.packages.index'));
    }

    public function test_empty_dashboards_show_zero_counts_and_useful_empty_states(): void
    {
        $this->actingAs(User::factory()->photographer()->create())->get(route('photographer.dashboard'))
            ->assertOk()->assertSee('No studios yet')->assertSee('No packages yet')
            ->assertViewHas('stats', ['Studios' => 0, 'Packages' => 0, 'Active packages' => 0, 'Bookings' => 0, 'Pending bookings' => 0, 'Invoices' => 0]);

        $this->actingAs(User::factory()->create())->get(route('client.dashboard'))->assertOk()
            ->assertSee('You have no bookings yet')->assertSee('You have no invoices yet')
            ->assertViewHas('stats', ['Bookings' => 0, 'Pending bookings' => 0, 'Invoices' => 0]);
    }
}
