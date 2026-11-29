<?php

namespace Tests\Feature\Client;

use App\Models\Package;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExplorationTest extends TestCase
{
    use RefreshDatabase;

    private function catalogPackage(Studio $studio, array $attributes = []): Package
    {
        return Package::factory()->withItems(2)->create(array_replace([
            'studio_id' => $studio->id, 'photographer_id' => $studio->photographer_id,
        ], $attributes));
    }

    public function test_client_can_explore_studios_and_packages_without_private_owner_data(): void
    {
        $studio = Studio::factory()->create();
        $package = $this->catalogPackage($studio, ['package_name' => 'Available Portrait', 'price' => '125.50', 'duration_hours' => 1.5]);
        $hidden = $this->catalogPackage($studio, ['package_name' => 'Hidden Inactive Package', 'is_active' => false]);
        $this->actingAs(User::factory()->create());
        $this->get(route('client.studios.index'))->assertOk()->assertSee($studio->studio_name);
        $this->get(route('client.studios.show', $studio))->assertOk()->assertSee('Available Portrait')->assertDontSee('Hidden Inactive Package')
            ->assertDontSee($studio->photographer->email)->assertDontSee($studio->photographer->address);
        $page = $this->get(route('client.packages.show', $package))->assertOk()->assertSee('125.50')->assertSee('1.5 hours');
        foreach ($package->items as $item) {
            $page->assertSee($item->item_name);
        }
        $page->assertDontSee($studio->photographer->email)->assertSee(route('client.bookings.create', $package));
        $this->get(route('client.packages.show', $hidden))->assertNotFound();
    }

    public function test_studio_search_location_filter_and_pagination(): void
    {
        Studio::factory()->create(['studio_name' => 'Coastal Light', 'location' => 'Galle']);
        Studio::factory()->create(['studio_name' => 'Mountain Light', 'location' => 'Kandy']);
        $this->actingAs(User::factory()->create())->get(route('client.studios.index', ['q' => 'Light', 'location' => 'Galle']))
            ->assertOk()->assertSee('Coastal Light')->assertDontSee('Mountain Light');
        Studio::factory()->count(12)->create(['location' => 'Galle']);
        $this->get(route('client.studios.index', ['location' => 'Galle', 'page' => 2]))
            ->assertOk()->assertViewHas('studios', fn ($s) => $s->total() === 13 && $s->count() === 1)
            ->assertSee('location=Galle');
    }

    public function test_package_search_price_duration_location_and_sorting(): void
    {
        $studio = Studio::factory()->create(['location' => 'Galle']);
        $a = $this->catalogPackage($studio, ['package_name' => 'Portrait A', 'price' => 100, 'duration_hours' => 1]);
        $b = $this->catalogPackage($studio, ['package_name' => 'Portrait B', 'price' => 200, 'duration_hours' => 2]);
        $this->catalogPackage($studio, ['package_name' => 'Long Portrait', 'price' => 300, 'duration_hours' => 4]);
        Package::factory()->create(['package_name' => 'Standalone Portrait', 'price' => 150]);
        $this->actingAs(User::factory()->create());
        $this->get(route('client.packages.index', ['q' => 'Portrait', 'location' => 'Galle', 'min_price' => 50, 'max_price' => 250, 'max_duration' => 2, 'sort' => 'price_desc']))
            ->assertOk()->assertViewHas('packages', fn ($p) => $p->pluck('id')->all() === [$b->id, $a->id]);
        $this->get(route('client.studios.show', [$studio, 'min_price' => 150, 'max_price' => 250]))
            ->assertOk()->assertViewHas('packages', fn ($p) => $p->pluck('id')->all() === [$b->id]);
        $this->get(route('client.packages.index', ['sort' => 'duration']))->assertOk();
    }

    public function test_historical_standalone_packages_are_hidden_and_empty_states_work(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('client.studios.index'))->assertOk()->assertSee('No studios match');
        $this->get(route('client.packages.index'))->assertOk()->assertSee('No available packages');
        $package = Package::factory()->create(['studio_id' => null]);
        $this->get(route('client.packages.index'))->assertOk()->assertDontSee($package->package_name);
        $this->get(route('client.packages.show', $package))->assertNotFound();
        $studio = Studio::factory()->create();
        $this->get(route('client.studios.show', $studio))->assertOk()->assertSee('No available packages');
    }

    public function test_catalog_pagination_preserves_filters_and_hides_inactive_packages(): void
    {
        Package::factory()->count(13)->create(['package_name' => 'Visible Portrait']);
        Package::factory()->inactive()->create(['package_name' => 'Secret Package']);
        $this->actingAs(User::factory()->create())->get(route('client.packages.index', ['q' => 'Portrait', 'page' => 2]))
            ->assertOk()->assertViewHas('packages', fn ($p) => $p->total() === 13 && $p->count() === 1)
            ->assertSee('q=Portrait')->assertDontSee('Secret Package');
    }

    public function test_corrupt_ownership_and_missing_resources_are_hidden(): void
    {
        $studio = Studio::factory()->create();
        $bad = Package::factory()->create(['studio_id' => $studio->id]);
        $client = User::factory()->create();
        $invalidStudio = Studio::factory()->create(['photographer_id' => $client->id, 'studio_name' => 'Invalid Owner Studio']);
        $badOwner = Package::factory()->create(['photographer_id' => $client->id]);
        $this->actingAs($client);
        foreach ([$bad, $badOwner] as $package) {
            $this->get(route('client.packages.show', $package))->assertNotFound();
        }
        $this->get(route('client.studios.index'))->assertOk()->assertDontSee('Invalid Owner Studio');
        $this->get(route('client.studios.show', $invalidStudio))->assertNotFound();
        $this->get(route('client.studios.show', 999999))->assertNotFound();
        $this->get(route('client.packages.show', 999999))->assertNotFound();
    }

    public function test_catalog_content_is_escaped_and_roles_are_enforced(): void
    {
        $studio = Studio::factory()->create(['description' => '<script>alert(1)</script>']);
        $package = $this->catalogPackage($studio);
        $routes = [route('client.studios.index'), route('client.studios.show', $studio), route('client.packages.index'), route('client.packages.show', $package)];
        foreach ($routes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        foreach (['photographer', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ($routes as $url) {
                $this->get($url)->assertForbidden();
            }
        }
        $this->actingAs(User::factory()->create())->get(route('client.studios.show', $studio))
            ->assertOk()->assertSee($studio->description)->assertDontSee($studio->description, false);
    }

    public static function invalidFilters(): array
    {
        return [
            [['q' => ['bad']], 'q'], [['q' => str_repeat('x', 101)], 'q'],
            [['max_price' => -1], 'max_price'], [['min_price' => 10, 'max_price' => 5], 'max_price'],
            [['max_duration' => 0], 'max_duration'], [['sort' => 'unsafe-column'], 'sort'],
            [['page' => 0], 'page'], [['studio_id' => 'bad'], 'studio_id'],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_catalog_filters_are_rejected(array $filters, string $field): void
    {
        $this->actingAs(User::factory()->create())->getJson(route('client.packages.index', $filters))->assertUnprocessable()->assertJsonValidationErrors($field);
    }
}
