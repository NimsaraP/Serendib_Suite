<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authentication_uses_local_assets_and_accessible_password_controls(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('Skip to content')
            ->assertSee('for="auth-password"', false)
            ->assertSee('aria-controls="auth-password"', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('images/figma/login-visual.png', false)
            ->assertDontSee('cdn.tailwindcss.com', false)
            ->assertDontSee('cdn.jsdelivr.net', false)
            ->assertDontSee('fonts.googleapis.com', false);
    }

    public function test_dashboard_activity_does_not_expose_other_users_records(): void
    {
        $mine = Booking::factory()->create();
        $other = Booking::factory()->create();
        $other->package->update(['package_name' => 'Private unrelated booking package']);
        foreach (['client' => $mine->client, 'photographer' => $mine->photographer] as $portal => $user) {
            $this->actingAs($user)->get(route($portal.'.dashboard'))->assertOk()
                ->assertSee($mine->package->package_name)
                ->assertDontSee('Private unrelated booking package');
        }
    }

    public function test_validation_errors_render_with_descriptions_even_for_array_input(): void
    {
        $this->actingAs(User::factory()->photographer()->create());
        $response = $this->from(route('photographer.studios.create'))->post(route('photographer.studios.store'), [
            'studio_name' => ['invalid'], 'location' => 'Galle', 'contact_email' => 'studio@example.com',
        ]);
        $this->followRedirects($response)->assertOk()
            ->assertSee('data-validation-summary', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="studio_name-error"', false);
    }

    public function test_invoice_summary_uses_exact_amounts_and_is_scoped_to_the_client(): void
    {
        $mine = Invoice::factory()->create(['total_amount' => '100.30', 'amount_paid' => '25.10']);
        Invoice::factory()->create(['total_amount' => '90000.00']);
        $this->actingAs($mine->client)->get(route('client.invoices.index'))->assertOk()
            ->assertSee('LKR 100.30')->assertSee('LKR 25.10')->assertSee('LKR 75.20')
            ->assertDontSee('90000.00');
    }
}
