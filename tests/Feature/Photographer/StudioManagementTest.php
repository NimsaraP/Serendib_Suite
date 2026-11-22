<?php

namespace Tests\Feature\Photographer;

use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudioManagementTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'studio_name' => 'Coastal Light Studio',
            'description' => 'Portrait photography',
            'location' => 'Galle',
            'contact_email' => 'studio@example.com',
            'contact_phone' => '0771234567',
        ], $overrides);
    }

    public function test_photographer_can_create_view_and_update_their_studio(): void
    {
        $owner = User::factory()->photographer()->create();
        $other = User::factory()->photographer()->create();
        $this->actingAs($owner);
        $this->get(route('photographer.studios.create'))->assertOk();

        $response = $this->post(route('photographer.studios.store'), $this->payload(['photographer_id' => $other->id]));
        $studio = $owner->studios()->sole();
        $response->assertRedirect(route('photographer.studios.show', $studio));
        $this->followRedirects($response)->assertOk()->assertSee('Coastal Light Studio');
        $this->get(route('photographer.studios.edit', $studio))->assertOk()->assertSee('Coastal Light Studio');

        $response = $this->put(route('photographer.studios.update', $studio), $this->payload([
            'studio_name' => 'Updated Studio', 'photographer_id' => $other->id,
        ]));
        $this->followRedirects($response)->assertOk()->assertSee('Updated Studio');
        $this->assertSame($owner->id, $studio->fresh()->photographer_id);
    }

    public function test_listing_is_scoped_and_has_an_empty_state(): void
    {
        $owner = User::factory()->photographer()->create();
        Studio::factory()->create(['studio_name' => 'Private Other Studio']);
        $this->actingAs($owner)->get(route('photographer.studios.index'))
            ->assertOk()->assertSee('No studios yet')->assertDontSee('Private Other Studio');

        Studio::factory()->create(['photographer_id' => $owner->id, 'studio_name' => 'My Studio']);
        $this->get(route('photographer.studios.index'))->assertOk()->assertSee('My Studio')->assertDontSee('Private Other Studio');
    }

    public static function invalidStudios(): array
    {
        return [
            'name missing' => ['studio_name', ''],
            'name too long' => ['studio_name', str_repeat('a', 256)],
            'location missing' => ['location', ''],
            'location too long' => ['location', str_repeat('a', 256)],
            'email invalid' => ['contact_email', 'invalid'],
            'phone too long' => ['contact_phone', str_repeat('1', 21)],
            'description too long' => ['description', str_repeat('a', 10001)],
        ];
    }

    #[DataProvider('invalidStudios')]
    public function test_invalid_data_is_rejected_for_create_and_update(string $field, mixed $value): void
    {
        $studio = Studio::factory()->create();
        $this->actingAs($studio->photographer);
        $before = $studio->fresh()->getAttributes();
        $data = $this->payload([$field => $value]);
        $this->post(route('photographer.studios.store'), $data)->assertSessionHasErrors($field);
        $this->put(route('photographer.studios.update', $studio), $data)->assertSessionHasErrors($field);
        $this->assertDatabaseCount('studios', 1);
        $this->assertSame($before, $studio->fresh()->getAttributes());
    }

    public function test_other_photographers_cannot_view_edit_or_update_a_studio(): void
    {
        $studio = Studio::factory()->create();
        $this->actingAs(User::factory()->photographer()->create());
        $this->get(route('photographer.studios.show', $studio))->assertForbidden();
        $this->get(route('photographer.studios.edit', $studio))->assertForbidden();
        $this->put(route('photographer.studios.update', $studio), $this->payload())->assertForbidden();
        $this->assertNotSame('Coastal Light Studio', $studio->fresh()->studio_name);
    }

    public function test_guests_clients_and_unknown_roles_cannot_access_any_studio_action(): void
    {
        $studio = Studio::factory()->create();
        $actions = [
            ['GET', 'index', []], ['GET', 'create', []], ['POST', 'store', []],
            ['GET', 'show', $studio], ['GET', 'edit', $studio], ['PUT', 'update', $studio],
        ];
        foreach ($actions as [$method, $action, $parameters]) {
            $this->call($method, route('photographer.studios.'.$action, $parameters), $this->payload())->assertRedirect(route('login'));
        }
        foreach (['client', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            foreach ($actions as [$method, $action, $parameters]) {
                $this->call($method, route('photographer.studios.'.$action, $parameters), $this->payload())->assertForbidden();
            }
        }
        $this->assertDatabaseCount('studios', 1);
    }

    public function test_missing_studio_returns_404_and_content_is_escaped(): void
    {
        $studio = Studio::factory()->create(['description' => '<script>alert(1)</script>']);
        $this->actingAs($studio->photographer)->get(route('photographer.studios.show', $studio))
            ->assertOk()->assertSee($studio->description)->assertDontSee($studio->description, false);
        $this->get(route('photographer.studios.show', 999999))->assertNotFound();
    }

    public function test_pagination_preserves_owner_scoping(): void
    {
        $owner = User::factory()->photographer()->create();
        Studio::factory()->count(13)->create(['photographer_id' => $owner->id]);
        Studio::factory()->create(['studio_name' => 'Other Secret Studio']);
        $this->actingAs($owner)->get(route('photographer.studios.index', ['page' => 2]))
            ->assertOk()->assertViewHas('studios', fn ($studios) => $studios->total() === 13 && $studios->count() === 1)
            ->assertDontSee('Other Secret Studio');
    }

    public function test_validation_redirect_keeps_input_and_renders_errors(): void
    {
        $this->actingAs(User::factory()->photographer()->create());
        $response = $this->from(route('photographer.studios.create'))->post(route('photographer.studios.store'), $this->payload(['contact_email' => 'invalid']));
        $response->assertRedirect(route('photographer.studios.create'));
        $this->followRedirects($response)->assertOk()->assertSee('Coastal Light Studio')->assertSee('Please correct the following:');
    }
}
