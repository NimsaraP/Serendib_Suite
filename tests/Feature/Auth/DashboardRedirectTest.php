<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardRedirectTest extends TestCase
{
    use RefreshDatabase;

    public static function guestEndpoints(): array
    {
        $cases = [];

        foreach (['client', 'photographer'] as $role) {
            foreach (['GET', 'POST'] as $method) {
                foreach (['/login', '/register/client', '/register/photographer'] as $path) {
                    $cases[$role.' '.$method.' '.$path] = [$role, $method, $path];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('guestEndpoints')]
    public function test_authenticated_users_leave_guest_endpoints_for_their_dashboard(string $role, string $method, string $path): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user);

        $response = $this->call($method, $path);
        $response->assertRedirect(route($role.'.dashboard'));
        $this->followRedirects($response)->assertOk();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_unknown_roles_are_denied_on_guest_pages_and_login(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'password' => 'SecurePass123!']);

        $this->post('/login', ['email' => $user->email, 'password' => 'SecurePass123!'])
            ->assertForbidden();

        foreach (['/login', '/register/client', '/register/photographer'] as $path) {
            $this->get($path)->assertForbidden();
            $this->post($path)->assertForbidden();
        }

        // An unsupported account can still end its session.
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public static function intendedDestinations(): array
    {
        return [
            'client opposite role' => ['client', '/photographer/dashboard'],
            'photographer opposite role' => ['photographer', '/client/dashboard'],
            'client external' => ['client', 'https://example.com/untrusted'],
            'photographer external' => ['photographer', 'https://example.com/untrusted'],
            'client missing page' => ['client', '/missing-page'],
            'photographer missing page' => ['photographer', '/missing-page'],
        ];
    }

    #[DataProvider('intendedDestinations')]
    public function test_login_always_reaches_the_correct_dashboard(string $role, string $intended): void
    {
        $user = User::factory()->create(['role' => $role, 'password' => 'SecurePass123!']);

        $response = $this->withSession(['url.intended' => $intended])->post('/login', [
            'email' => $user->email,
            'password' => 'SecurePass123!',
        ]);

        $response->assertRedirect(route($role.'.dashboard'));
        $this->followRedirects($response)->assertOk()->assertSee($user->full_name);
        $this->assertAuthenticatedAs($user);
    }

    #[DataProvider('intendedDestinations')]
    public function test_registration_always_reaches_the_correct_dashboard(string $role, string $intended): void
    {
        $response = $this->withSession(['url.intended' => $intended])->post('/register/'.$role, [
            'full_name' => 'Dashboard Test User',
            'email' => 'dashboard@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertRedirect(route($role.'.dashboard'));
        $this->followRedirects($response)->assertOk()->assertSee('Dashboard Test User');
        $this->assertAuthenticated();
        $this->assertSame($role, auth()->user()->role);
    }
}
