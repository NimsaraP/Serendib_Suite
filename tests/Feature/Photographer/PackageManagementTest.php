<?php

namespace Tests\Feature\Photographer;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\PackageItem;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class PackageManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'package_name' => 'Portrait Essentials', 'description' => 'A portrait session',
            'studio_id' => auth()->user()?->studios()->value('id'), 'price' => '250.00', 'duration_hours' => '1.5',
            'is_active' => '1', 'items' => ['20 edited photos', 'Online gallery'],
        ], $overrides);
    }

    private function selectedOption(string $html, string $field): ?string
    {
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $option = (new \DOMXPath($document))->query('//select[@name="'.$field.'"]/option[@selected]')->item(0);

        return $option?->getAttribute('value');
    }

    public function test_owner_can_create_view_and_edit_a_package_with_items(): void
    {
        $studio = Studio::factory()->create();
        $other = Studio::factory()->create(['studio_name' => 'Other Private Studio']);
        $this->actingAs($studio->photographer);
        $this->get(route('photographer.packages.create'))->assertOk()->assertSee($studio->studio_name)->assertDontSee('Other Private Studio');
        $response = $this->post(route('photographer.packages.store'), $this->payload([
            'studio_id' => $studio->id, 'photographer_id' => $other->photographer_id,
        ]));
        $package = $studio->photographer->packages()->sole();
        $response->assertRedirect(route('photographer.packages.show', $package));
        $this->followRedirects($response)->assertOk()->assertSee('20 edited photos')->assertSee($studio->studio_name);
        $this->assertSame(['20 edited photos', 'Online gallery'], $package->items()->orderBy('id')->pluck('item_name')->all());
        $this->get(route('photographer.packages.edit', $package))->assertOk()->assertSee('Portrait Essentials')->assertDontSee('Other Private Studio');

        $response = $this->put(route('photographer.packages.update', $package), $this->payload([
            'package_name' => 'Updated Package', 'items' => ['Album included'],
            'photographer_id' => $other->photographer_id,
        ]));
        $this->followRedirects($response)->assertOk()->assertSee('Album included')->assertDontSee('20 edited photos');
        $this->assertSame($studio->photographer_id, $package->fresh()->photographer_id);
        $this->assertSame($studio->id, $package->fresh()->studio_id);
        $this->assertSame(['Album included'], $package->items()->pluck('item_name')->all());
    }

    public function test_form_items_can_be_added_removed_and_edited_one_per_line(): void
    {
        $owner = User::factory()->photographer()->create();
        Studio::factory()->create(['photographer_id' => $owner->id]);
        $this->actingAs($owner);
        $this->post(route('photographer.packages.store'), $this->payload(['items_text' => "  Album  \r\n\r\n Edited photos "]))->assertSessionHasNoErrors();
        $package = $owner->packages()->sole();
        $this->assertSame(['Album', 'Edited photos'], $package->items()->pluck('item_name')->all());
        $this->put(route('photographer.packages.update', $package), $this->payload(['items_text' => "New album\nPrivate gallery"]))->assertSessionHasNoErrors();
        $this->assertSame(['New album', 'Private gallery'], $package->items()->pluck('item_name')->all());
    }

    public function test_listing_is_scoped_and_has_an_empty_state(): void
    {
        $owner = User::factory()->photographer()->create();
        Package::factory()->create(['package_name' => 'Other Private Package']);
        $this->actingAs($owner)->get(route('photographer.packages.index'))
            ->assertOk()->assertSee('No packages yet')->assertDontSee('Other Private Package');
        Package::factory()->inactive()->create(['photographer_id' => $owner->id, 'package_name' => 'My Archived Package']);
        $this->get(route('photographer.packages.index'))->assertOk()->assertSee('My Archived Package')->assertSee('Inactive')->assertDontSee('Other Private Package');
    }

    public static function invalidPackages(): array
    {
        return [
            'name missing' => ['package_name', '', 'package_name'],
            'name too long' => ['package_name', str_repeat('x', 256), 'package_name'],
            'negative price' => ['price', -1, 'price'],
            'nonnumeric price' => ['price', 'abc', 'price'],
            'price precision' => ['price', '1.234', 'price'],
            'price overflow' => ['price', '100000000.00', 'price'],
            'duration zero' => ['duration_hours', 0, 'duration_hours'],
            'duration negative' => ['duration_hours', -1, 'duration_hours'],
            'duration precision' => ['duration_hours', '1.25', 'duration_hours'],
            'duration overflow' => ['duration_hours', '1000.0', 'duration_hours'],
            'invalid status' => ['is_active', 'yes', 'is_active'],
            'missing studio' => ['studio_id', 999999, 'studio_id'],
            'empty items' => ['items', [], 'items'],
            'item too long' => ['items', [str_repeat('x', 256)], 'items.0'],
            'blank item' => ['items', [' '], 'items.0'],
            'nested item' => ['items', [['item_name' => 'Bad shape']], 'items.0'],
            'duplicate items' => ['items', ['Album', 'album'], 'items.0'],
            'too many items' => ['items', array_map(fn ($i) => 'Item '.$i, range(1, 51)), 'items'],
            'blank item textarea' => ['items_text', " \n ", 'items'],
        ];
    }

    #[DataProvider('invalidPackages')]
    public function test_invalid_data_cannot_create_or_change_a_package(string $field, mixed $value, string $error): void
    {
        $package = Package::factory()->withItems(2)->create();
        $this->actingAs($package->photographer);
        $before = $package->fresh()->getAttributes();
        $items = $package->items()->pluck('item_name')->all();
        $data = $this->payload([$field => $value]);
        $this->post(route('photographer.packages.store'), $data)->assertSessionHasErrors($error);
        $this->put(route('photographer.packages.update', $package), $data)->assertSessionHasErrors($error);
        $this->assertDatabaseCount('packages', 1);
        $this->assertSame($before, $package->fresh()->getAttributes());
        $this->assertSame($items, $package->items()->pluck('item_name')->all());
    }

    public function test_studio_selection_must_belong_to_the_photographer(): void
    {
        $package = Package::factory()->create();
        $studioId = $package->studio_id;
        $otherStudio = Studio::factory()->create();
        $this->actingAs($package->photographer);
        $data = $this->payload(['studio_id' => $otherStudio->id]);
        $this->post(route('photographer.packages.store'), $data)->assertSessionHasErrors('studio_id');
        $this->put(route('photographer.packages.update', $package), $data)->assertSessionHasErrors('studio_id');
        $this->assertSame($studioId, $package->fresh()->studio_id);
    }

    public function test_owner_can_deactivate_and_reactivate_without_changing_bookings_or_invoices(): void
    {
        $package = Package::factory()->withItems(2)->create(['price' => '200.00']);
        $booking = Booking::factory()->accepted()->create(['package_id' => $package->id]);
        $invoice = Invoice::factory()->create(['booking_id' => $booking->id]);
        $bookingBefore = $booking->fresh()->getAttributes();
        $invoiceBefore = $invoice->fresh()->getAttributes();
        $this->actingAs($package->photographer);
        foreach ([false, true] as $active) {
            $response = $this->patch(route('photographer.packages.status', $package), ['is_active' => $active]);
            $this->followRedirects($response)->assertOk()->assertSee($active ? 'Active' : 'Inactive');
            $this->assertSame($active, $package->fresh()->is_active);
        }
        $this->put(route('photographer.packages.update', $package), $this->payload(['price' => '500.00']))->assertSessionHasNoErrors();
        $this->assertSame($bookingBefore, $booking->fresh()->getAttributes());
        $this->assertSame($invoiceBefore, $invoice->fresh()->getAttributes());
        $this->assertSame('500.00', $package->fresh()->price);
        $this->assertSame($package->id, $booking->fresh()->package_id);
    }

    public function test_status_requires_a_boolean_and_only_updates_status(): void
    {
        $package = Package::factory()->create();
        $this->actingAs($package->photographer);
        foreach ([[], ['is_active' => 'maybe']] as $data) {
            $this->patch(route('photographer.packages.status', $package), $data)->assertSessionHasErrors('is_active');
        }
        $this->patch(route('photographer.packages.status', $package), ['is_active' => false, 'price' => '999.00'])->assertSessionHasNoErrors();
        $this->assertSame($package->price, $package->fresh()->price);
        $this->assertFalse($package->fresh()->is_active);
    }

    public function test_another_photographer_cannot_read_or_mutate_a_package(): void
    {
        $package = Package::factory()->withItems(2)->create();
        $before = $package->fresh()->getAttributes();
        $this->actingAs(User::factory()->photographer()->create());
        $this->get(route('photographer.packages.show', $package))->assertForbidden();
        $this->get(route('photographer.packages.edit', $package))->assertForbidden();
        $this->put(route('photographer.packages.update', $package), $this->payload())->assertForbidden();
        $this->patch(route('photographer.packages.status', $package), ['is_active' => false])->assertForbidden();
        $this->assertSame($before, $package->fresh()->getAttributes());
        $this->assertSame(2, $package->items()->count());
    }

    public function test_guests_clients_and_unknown_roles_are_denied_all_package_actions(): void
    {
        $package = Package::factory()->create();
        $actions = [
            ['GET', 'index', []], ['GET', 'create', []], ['POST', 'store', []],
            ['GET', 'show', $package], ['GET', 'edit', $package], ['PUT', 'update', $package], ['PATCH', 'status', $package],
        ];
        foreach ($actions as [$method, $action, $parameters]) {
            $this->call($method, route('photographer.packages.'.$action, $parameters), $this->payload())->assertRedirect(route('login'));
        }
        foreach (['client', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ($actions as [$method, $action, $parameters]) {
                $this->call($method, route('photographer.packages.'.$action, $parameters), $this->payload())->assertForbidden();
            }
        }
        $this->assertDatabaseCount('packages', 1);
    }

    public function test_item_write_failure_rolls_back_package_and_item_changes(): void
    {
        $package = Package::factory()->withItems(2)->create();
        $before = $package->fresh()->getAttributes();
        $items = $package->items()->pluck('id')->all();
        $this->actingAs($package->photographer);
        PackageItem::creating(function (PackageItem $item) {
            if ($item->item_name === 'Fail write') {
                throw new RuntimeException('Simulated item failure');
            }
        });
        $data = $this->payload(['items' => ['First item', 'Fail write']]);
        $this->post(route('photographer.packages.store'), $data)->assertStatus(500);
        $this->assertDatabaseCount('packages', 1);
        $this->put(route('photographer.packages.update', $package), $data)->assertStatus(500);
        $this->assertSame($before, $package->fresh()->getAttributes());
        $this->assertSame($items, $package->items()->pluck('id')->all());
    }

    public function test_missing_package_returns_404_and_item_content_is_escaped(): void
    {
        $package = Package::factory()->create();
        $name = '<script>alert(1)</script>';
        $package->items()->create(['item_name' => $name]);
        $this->actingAs($package->photographer)->get(route('photographer.packages.show', $package))
            ->assertOk()->assertSee($name)->assertDontSee($name, false);
        $this->get(route('photographer.packages.show', 999999))->assertNotFound();
    }

    public function test_pagination_remains_scoped_to_owner(): void
    {
        $owner = User::factory()->photographer()->create();
        Package::factory()->count(13)->create(['photographer_id' => $owner->id]);
        Package::factory()->create(['package_name' => 'Other Secret Package']);
        $this->actingAs($owner)->get(route('photographer.packages.index', ['page' => 2]))
            ->assertOk()->assertViewHas('packages', fn ($packages) => $packages->total() === 13 && $packages->count() === 1)
            ->assertDontSee('Other Secret Package');
    }

    public function test_validation_redirect_renders_old_text_and_errors_safely(): void
    {
        $this->actingAs(User::factory()->photographer()->create());
        $response = $this->from(route('photographer.packages.create'))->post(route('photographer.packages.store'), $this->payload([
            'price' => -1, 'items_text' => "Keep album\nKeep photos",
        ]));
        $response->assertRedirect(route('photographer.packages.create'));
        $this->followRedirects($response)->assertOk()->assertSee('Keep album')->assertSee('Keep photos')->assertSee('Please correct the following:');
    }

    public static function malformedSelectors(): array
    {
        return [
            'create array studio' => ['studio_id', false],
            'edit array studio' => ['studio_id', true],
            'create array availability' => ['is_active', false],
            'edit array availability' => ['is_active', true],
        ];
    }

    #[DataProvider('malformedSelectors')]
    public function test_malformed_selectors_render_validation_redirects_without_changing_records(string $field, bool $editing): void
    {
        $studio = Studio::factory()->create();
        $otherStudio = Studio::factory()->create(['photographer_id' => $studio->photographer_id]);
        $package = Package::factory()->withItems(2)->inactive()->create(['photographer_id' => $studio->photographer_id, 'studio_id' => $studio->id]);
        $before = $package->fresh()->getAttributes();
        $items = $package->items()->orderBy('id')->get()->toArray();
        $this->actingAs($studio->photographer);
        $form = $editing ? route('photographer.packages.edit', $package) : route('photographer.packages.create');
        $data = $this->payload(['studio_id' => (string) $otherStudio->id, $field => ['Unexpected']]);

        $json = $editing
            ? $this->putJson(route('photographer.packages.update', $package), $data)
            : $this->postJson(route('photographer.packages.store'), $data);
        $json->assertUnprocessable()->assertJsonValidationErrors($field);

        $response = $editing
            ? $this->from($form)->put(route('photographer.packages.update', $package), $data)
            : $this->from($form)->post(route('photographer.packages.store'), $data);
        $response->assertRedirect($form);
        $page = $this->followRedirects($response)->assertOk()->assertSee('Please correct the following:');
        if ($field === 'studio_id') {
            $this->assertSame('1', $this->selectedOption($page->getContent(), 'is_active'));
            $this->assertSame($editing ? (string) $studio->id : '', $this->selectedOption($page->getContent(), 'studio_id'));
        } else {
            $this->assertSame((string) $otherStudio->id, $this->selectedOption($page->getContent(), 'studio_id'));
            $this->assertSame($editing ? '0' : '1', $this->selectedOption($page->getContent(), 'is_active'));
        }
        $this->assertDatabaseCount('packages', 1);
        $this->assertDatabaseCount('package_items', 2);
        $this->assertSame($before, $package->fresh()->getAttributes());
        $this->assertSame($items, $package->items()->orderBy('id')->get()->toArray());
    }

    public static function validAvailabilityValues(): array
    {
        return [['0'], ['1'], [false], [true]];
    }

    #[DataProvider('validAvailabilityValues')]
    public function test_valid_selector_old_input_is_preserved_after_other_validation_errors(string|bool $active): void
    {
        $studio = Studio::factory()->create();
        $package = Package::factory()->withItems(2)->create(['photographer_id' => $studio->photographer_id]);
        $before = $package->fresh()->getAttributes();
        $items = $package->items()->orderBy('id')->get()->toArray();
        $this->actingAs($studio->photographer);
        foreach ([false, true] as $editing) {
            $form = $editing ? route('photographer.packages.edit', $package) : route('photographer.packages.create');
            $data = $this->payload(['studio_id' => (string) $studio->id, 'is_active' => $active, 'price' => '-1']);
            $response = $editing
                ? $this->from($form)->put(route('photographer.packages.update', $package), $data)
                : $this->from($form)->post(route('photographer.packages.store'), $data);
            $response->assertRedirect($form);
            $page = $this->followRedirects($response)->assertOk()->assertSee('Please correct the following:');
            $this->assertSame((string) $studio->id, $this->selectedOption($page->getContent(), 'studio_id'));
            $this->assertSame((string) (int) $active, $this->selectedOption($page->getContent(), 'is_active'));
        }
        $this->assertDatabaseCount('packages', 1);
        $this->assertDatabaseCount('package_items', 2);
        $this->assertSame($before, $package->fresh()->getAttributes());
        $this->assertSame($items, $package->items()->orderBy('id')->get()->toArray());
    }

    public function test_corrupt_studio_relationship_does_not_disclose_other_owners_studio(): void
    {
        $studio = Studio::factory()->create(['studio_name' => 'Other Secret Studio']);
        $package = Package::factory()->create(['studio_id' => $studio->id]);
        $this->actingAs($package->photographer)->get(route('photographer.packages.index'))
            ->assertOk()->assertDontSee('Other Secret Studio');
        $this->get(route('photographer.packages.show', $package))
            ->assertOk()->assertDontSee('Other Secret Studio')->assertSee('No studio assigned');
    }
}
