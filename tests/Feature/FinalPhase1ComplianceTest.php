<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FinalPhase1ComplianceTest extends TestCase
{
    use RefreshDatabase;

    private function packageData(array $changes = []): array
    {
        return array_replace(['package_name' => 'Studio Portrait', 'description' => 'Studio session', 'price' => '100.00', 'duration_hours' => '2.0', 'is_active' => '1', 'items_text' => "Album\nGallery"], $changes);
    }

    public function test_new_packages_require_an_owned_studio_even_when_inactive(): void
    {
        $owner = User::factory()->photographer()->create();
        $otherStudio = Studio::factory()->create();
        $this->actingAs($owner);
        foreach ([null, [], $otherStudio->id, 999999] as $studio) {
            $this->postJson(route('photographer.packages.store'), $this->packageData(['studio_id' => $studio, 'is_active' => '0']))
                ->assertUnprocessable()->assertJsonValidationErrors('studio_id');
        }
        $this->assertDatabaseCount('packages', 0);
        $this->assertDatabaseCount('package_items', 0);
        $studio = Studio::factory()->create(['photographer_id' => $owner->id]);
        $response = $this->post(route('photographer.packages.store'), $this->packageData(['studio_id' => $studio->id]));
        $response->assertRedirect();
        $this->followRedirects($response)->assertOk()->assertSee($studio->studio_name)->assertSee('Gallery');
        $this->assertSame($studio->id, Package::sole()->studio_id);
    }

    public function test_legacy_standalone_records_remain_readable_and_require_explicit_assignment_for_new_bookings(): void
    {
        $package = Package::factory()->withItems(2)->create(['studio_id' => null]);
        $booking = Booking::factory()->accepted()->create(['package_id' => $package->id, 'studio_id' => null]);
        $invoice = Invoice::factory()->create(['booking_id' => $booking->id]);
        $beforeBooking = $booking->fresh()->getAttributes();
        $beforeInvoice = $invoice->fresh()->getAttributes();
        $beforePackage = $package->fresh()->getAttributes();
        $this->actingAs($booking->client)->get(route('client.bookings.show', $booking))->assertOk();
        $this->get(route('client.invoices.show', $invoice))->assertOk()->assertSee('No studio assigned (historical booking)');
        $this->get(route('client.packages.show', $package))->assertNotFound();
        $this->post(route('client.bookings.store', $package), ['event_date' => today()->addWeek()->toDateString(), 'event_location' => 'Galle'])->assertNotFound();
        $this->assertSame($beforePackage, $package->fresh()->getAttributes());
        $this->actingAs($booking->photographer);
        $this->get(route('photographer.packages.show', $package))->assertOk()->assertSee('Assign a studio');
        $this->get(route('photographer.packages.edit', $package))->assertOk();
        $this->get(route('photographer.bookings.show', $booking))->assertOk();
        $this->get(route('photographer.invoices.show', $invoice))->assertOk();
        $this->patchJson(route('photographer.packages.status', $package), ['is_active' => true])->assertUnprocessable()->assertJsonValidationErrors('is_active');
        $this->assertSame($beforePackage, $package->fresh()->getAttributes());
        $this->patch(route('photographer.packages.status', $package), ['is_active' => false])->assertRedirect();
        $this->assertFalse($package->fresh()->is_active);
        $this->putJson(route('photographer.packages.update', $package), $this->packageData(['studio_id' => null]))->assertUnprocessable()->assertJsonValidationErrors('studio_id');
        $other = Studio::factory()->create();
        $this->putJson(route('photographer.packages.update', $package), $this->packageData(['studio_id' => $other->id]))->assertUnprocessable();
        $studio = Studio::factory()->create(['photographer_id' => $package->photographer_id]);
        $response = $this->put(route('photographer.packages.update', $package), $this->packageData(['studio_id' => $studio->id]));
        $response->assertRedirect();
        $this->followRedirects($response)->assertOk()->assertSee($studio->studio_name);
        $this->assertSame($studio->id, $package->fresh()->studio_id);
        $this->assertTrue($package->fresh()->is_active);
        $this->actingAs($booking->client)->get(route('client.bookings.create', $package))->assertOk();
        $this->post(route('client.bookings.store', $package), ['event_date' => today()->addWeek()->toDateString(), 'event_location' => 'New venue'])->assertRedirect();
        $newBooking = Booking::latest('id')->firstOrFail();
        $this->assertSame($studio->id, $newBooking->studio_id);
        $this->assertSame($beforeBooking, $booking->fresh()->getAttributes());
        $this->assertSame($beforeInvoice, $invoice->fresh()->getAttributes());
        $this->assertNull($booking->fresh()->studio_id);
    }

    public function test_corrupt_studio_ownership_cannot_be_activated_or_booked(): void
    {
        $studio = Studio::factory()->create();
        $package = Package::factory()->inactive()->create(['studio_id' => $studio->id]);
        $before = $package->fresh()->getAttributes();
        $this->actingAs($package->photographer)->patchJson(route('photographer.packages.status', $package), ['is_active' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('is_active');
        $this->assertSame($before, $package->fresh()->getAttributes());
        $this->actingAs(User::factory()->create())->get(route('client.bookings.create', $package))->assertNotFound();
    }

    public function test_invoice_parties_reflect_current_profiles_without_changing_historical_amounts_or_dates(): void
    {
        $booking = Booking::factory()->accepted()->create(['package_price' => '123.45']);
        $invoice = Invoice::factory()->partiallyPaid(20)->create(['booking_id' => $booking->id, 'notes' => '<script>bad</script>']);
        $client = $booking->client;
        $this->actingAs($booking->photographer)->get(route('photographer.invoices.show', $invoice))->assertOk()
            ->assertSee($client->full_name)->assertSee($client->email)->assertSee($client->phone)
            ->assertSee($booking->studio->studio_name)->assertSee($booking->photographer->full_name)
            ->assertSee('103.45')->assertSee('current profiles')->assertDontSee('<script>bad</script>', false);
        $beforeInvoice = $invoice->fresh()->getAttributes();
        $beforeBooking = $booking->fresh()->getAttributes();
        $this->actingAs($client)->patch(route('client.profile.update'), [
            'full_name' => 'New Contact Name', 'email' => $client->email, 'phone' => '0777777777', 'address' => 'Current Contact Address',
        ])->assertRedirect();
        foreach (['client' => $client, 'photographer' => $booking->photographer] as $portal => $actor) {
            $this->actingAs($actor)->get(route($portal.'.invoices.show', $invoice))->assertOk()
                ->assertSee('New Contact Name')->assertSee('0777777777')->assertSee('Current Contact Address')->assertSee('123.45');
        }
        $this->assertSame($beforeInvoice, $invoice->fresh()->getAttributes());
        $this->assertSame($beforeBooking, $booking->fresh()->getAttributes());
        $this->actingAs(User::factory()->photographer()->create())->get(route('photographer.invoices.show', $invoice))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('client.invoices.show', $invoice))->assertForbidden();
    }

    public function test_only_assigned_photographer_sees_relevant_booking_contacts(): void
    {
        $booking = Booking::factory()->create();
        $other = Booking::factory()->create();
        $this->actingAs($booking->photographer)->get(route('photographer.bookings.show', $booking))->assertOk()
            ->assertSee($booking->client->email)->assertDontSee($other->client->email);
        $this->get(route('photographer.bookings.show', $other))->assertForbidden();
        $this->actingAs($booking->client)->get(route('client.studios.show', $booking->studio))->assertOk()
            ->assertDontSee($booking->photographer->email)->assertDontSee($other->client->email);
    }

    public static function roles(): array
    {
        return [['client'], ['photographer']];
    }

    #[DataProvider('roles')]
    public function test_searches_preserve_owner_scope_and_do_not_escape_through_or_clauses(string $role): void
    {
        $mine = Booking::factory()->accepted()->create();
        $mine->package->update(['package_name' => 'Needle Portrait']);
        $mine->client->update(['full_name' => 'Specific Search Client']);
        $invoice = Invoice::factory()->create(['booking_id' => $mine->id, 'invoice_number' => 'INV-Needle-Mine']);
        $other = Booking::factory()->accepted()->create();
        $other->package->update(['package_name' => 'Needle Portrait']);
        $other->client->update(['full_name' => 'Specific Search Client']);
        Invoice::factory()->create(['booking_id' => $other->id, 'invoice_number' => 'INV-Needle-Foreign']);
        $actor = $role === 'client' ? $mine->client : $mine->photographer;
        $this->actingAs($actor);
        foreach (['bookings' => [$mine, 'bookings'], 'invoices' => [$invoice, 'invoices']] as $resource => [$record, $viewKey]) {
            $queries = ['Needle', 'Booking #'.$mine->id, '%', 'Specific Search Client'];
            if ($resource === 'invoices') {
                $queries[] = 'INV-Needle-Mine';
            }
            foreach ($queries as $q) {
                $expected = $q === 'Specific Search Client' && $role === 'client' ? [] : [$record->id];
                $this->get(route($role.'.'.$resource.'.index', ['q' => $q]))->assertOk()
                    ->assertViewHas($viewKey, fn ($records) => $records->pluck('id')->all() === $expected)
                    ->assertDontSee('INV-Needle-Foreign');
            }
            $this->get(route($role.'.'.$resource.'.index', ['q' => "%' OR 1=1 --"]))->assertOk()
                ->assertViewHas($viewKey, fn ($records) => $records->isEmpty());
            foreach ([['bad'], str_repeat('x', 101)] as $q) {
                $this->getJson(route($role.'.'.$resource.'.index', ['q' => $q]))->assertUnprocessable()->assertJsonValidationErrors('q');
            }
        }
    }

    #[DataProvider('roles')]
    public function test_search_keeps_filters_and_pagination(string $role): void
    {
        $first = Booking::factory()->accepted()->create();
        $first->package->update(['package_name' => 'Paginated Portrait']);
        $attributes = ['client_id' => $first->client_id, 'photographer_id' => $first->photographer_id, 'package_id' => $first->package_id, 'studio_id' => $first->studio_id];
        $bookings = Booking::factory()->accepted()->count(12)->create($attributes)->prepend($first);
        foreach ($bookings as $booking) {
            Invoice::factory()->create(['booking_id' => $booking->id]);
        }
        $this->actingAs($role === 'client' ? $first->client : $first->photographer);
        $this->get(route($role.'.bookings.index', ['q' => 'Paginated', 'status' => 'accepted', 'event_status' => 'upcoming', 'page' => 2]))->assertOk()
            ->assertViewHas('bookings', fn ($records) => $records->total() === 13 && $records->count() === 1)
            ->assertSee('q=Paginated')->assertSee('status=accepted');
        $this->get(route($role.'.invoices.index', ['q' => 'Paginated', 'status' => 'Unpaid', 'page' => 2]))->assertOk()
            ->assertViewHas('invoices', fn ($records) => $records->total() === 13 && $records->count() === 1)
            ->assertSee('q=Paginated')->assertSee('status=Unpaid');
        $this->get(route($role.'.invoices.index', ['q' => 'Paginated', 'status' => 'Paid']))->assertOk()
            ->assertViewHas('invoices', fn ($records) => $records->isEmpty());
    }
}
