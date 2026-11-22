<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public static function dashboards(): array
    {
        return [
            'client' => ['client', 'client.dashboard', 'Client Dashboard'],
            'photographer' => ['photographer', 'photographer.dashboard', 'Photographer Dashboard'],
        ];
    }

    #[DataProvider('dashboards')]
    public function test_guests_are_redirected_to_login(string $role, string $route, string $heading): void
    {
        $response = $this->get(route($route));

        $response->assertRedirect(route('login'));
        $this->followRedirects($response)->assertOk()->assertSee('Welcome to SerendibSuite');
    }

    public function test_dashboard_gateway_requires_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    #[DataProvider('dashboards')]
    public function test_each_role_can_view_its_dashboard_and_account_information(string $role, string $route, string $heading): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get(route($route))
            ->assertOk()
            ->assertSee($heading)
            ->assertSee($user->full_name)
            ->assertSee($user->email)
            ->assertSee(route('home'))
            ->assertSee(route($route))
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false);
    }

    #[DataProvider('dashboards')]
    public function test_opposite_role_is_forbidden(string $role, string $route, string $heading): void
    {
        $otherRole = $role === 'client' ? 'photographer' : 'client';

        $this->actingAs(User::factory()->create(['role' => $otherRole]))
            ->get(route($route))->assertForbidden();
    }

    public function test_unknown_role_is_forbidden_from_all_dashboard_routes(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach (['dashboard', 'client.dashboard', 'photographer.dashboard'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    #[DataProvider('dashboards')]
    public function test_welcome_navigation_reaches_the_correct_dashboard(string $role, string $route, string $heading): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('home'))->assertOk()->assertSee(route('dashboard'));

        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route($route));
        $this->followRedirects($response)->assertOk()->assertSee($heading);
    }

    public function test_account_information_is_html_escaped(): void
    {
        $name = '<script>alert("unsafe")</script>';
        $user = User::factory()->create(['full_name' => $name]);

        $this->actingAs($user)->get(route('client.dashboard'))
            ->assertOk()->assertSee($name)->assertDontSee($name, false)
            ->assertDontSee($user->password, false);
    }

    #[DataProvider('dashboards')]
    public function test_logout_returns_to_login_and_removes_dashboard_access(string $role, string $route, string $heading): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));

        $response = $this->post(route('logout'));
        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->followRedirects($response)->assertOk();
        $this->get(route($route))->assertRedirect(route('login'));
    }
}
