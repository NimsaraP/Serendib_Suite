<?php

namespace Tests\Feature\Auth;

use App\Models\Package;
use App\Models\Studio;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CsrfProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Exercise the real web middleware, disabling only its test-mode bypass.
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
    }

    public static function protectedPosts(): array
    {
        $cases = [];

        foreach (['/login', '/register/client', '/register/photographer', '/logout'] as $path) {
            foreach ([null, 'incorrect-token'] as $token) {
                $cases[$path.' '.($token === null ? 'missing' : 'invalid')] = [$path, $token];
            }
        }

        return $cases;
    }

    #[DataProvider('protectedPosts')]
    public function test_authentication_posts_reject_missing_or_invalid_tokens(string $path, ?string $token): void
    {
        if ($path === '/logout') {
            $this->actingAs(User::factory()->create());
        }

        $count = User::count();
        $this->withSession(['_token' => 'valid-session-token'])
            ->post($path, $token === null ? [] : ['_token' => $token])
            ->assertStatus(419);

        $this->assertDatabaseCount('users', $count);

        if ($path === '/logout') {
            $this->assertAuthenticated();
        }
    }

    public function test_login_accepts_a_valid_csrf_token_and_reaches_the_dashboard(): void
    {
        $user = User::factory()->create(['password' => 'SecurePass123!']);

        $response = $this->withSession(['_token' => 'valid-session-token'])->post('/login', [
            '_token' => 'valid-session-token',
            'email' => $user->email,
            'password' => 'SecurePass123!',
        ]);

        $response->assertRedirect(route('client.dashboard'));
        $this->followRedirects($response)->assertOk();
    }

    public function test_dashboard_logout_form_token_is_accepted(): void
    {
        $this->actingAs(User::factory()->create());
        $page = $this->get(route('client.dashboard'))->assertOk();
        preg_match('/name="_token" value="([^"]+)"/', $page->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        $response = $this->post(route('logout'), ['_token' => $matches[1]]);
        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->followRedirects($response)->assertOk();
    }

    public function test_studio_and_package_mutations_reject_missing_and_invalid_csrf_tokens(): void
    {
        $studio = Studio::factory()->create();
        $package = Package::factory()->create(['photographer_id' => $studio->photographer_id]);
        $this->actingAs($studio->photographer);
        $studioBefore = $studio->fresh()->getAttributes();
        $packageBefore = $package->fresh()->getAttributes();
        $actions = [
            ['POST', route('photographer.studios.store')],
            ['PUT', route('photographer.studios.update', $studio)],
            ['POST', route('photographer.packages.store')],
            ['PUT', route('photographer.packages.update', $package)],
            ['PATCH', route('photographer.packages.status', $package)],
        ];
        foreach ($actions as [$method, $url]) {
            foreach ([[], ['_token' => 'wrong-token']] as $data) {
                $this->withSession(['_token' => 'valid-session-token'])
                    ->call($method, $url, $data)->assertStatus(419);
            }
        }
        $this->assertDatabaseCount('studios', 1);
        $this->assertDatabaseCount('packages', 1);
        $this->assertSame($studioBefore, $studio->fresh()->getAttributes());
        $this->assertSame($packageBefore, $package->fresh()->getAttributes());
    }

    public function test_studio_and_package_form_tokens_allow_valid_saves(): void
    {
        $owner = User::factory()->photographer()->create();
        $this->actingAs($owner);
        $page = $this->get(route('photographer.studios.create'))->assertOk();
        preg_match('/name="_token" value="([^"]+)"/', $page->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $response = $this->post(route('photographer.studios.store'), [
            '_token' => $matches[1], 'studio_name' => 'CSRF Studio',
            'location' => 'Galle', 'contact_email' => 'studio@example.com',
        ]);
        $this->followRedirects($response)->assertOk()->assertSee('CSRF Studio');

        $page = $this->get(route('photographer.packages.create'))->assertOk();
        preg_match('/name="_token" value="([^"]+)"/', $page->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $response = $this->post(route('photographer.packages.store'), [
            '_token' => $matches[1], 'package_name' => 'CSRF Package',
            'studio_id' => $owner->studios()->sole()->id, 'price' => '100.00',
            'duration_hours' => '1.0', 'is_active' => '1', 'items_text' => "Album\nGallery",
        ]);
        $this->followRedirects($response)->assertOk()->assertSee('CSRF Package')->assertSee('Gallery');
    }
}
