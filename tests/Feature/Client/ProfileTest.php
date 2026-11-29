<?php

namespace Tests\Feature\Client;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function details(User $user, array $changes = []): array
    {
        return array_replace(['full_name' => 'Updated Client', 'email' => $user->email, 'phone' => '0771234567', 'address' => 'Galle, Sri Lanka'], $changes);
    }

    public function test_guests_and_other_roles_cannot_use_client_profile(): void
    {
        $this->get(route('client.profile.show'))->assertRedirect(route('login'));
        $this->patch(route('client.profile.update'), [])->assertRedirect(route('login'));
        foreach (['photographer', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('client.profile.show'))->assertForbidden();
            $this->patch(route('client.profile.update'), [])->assertForbidden();
        }
    }

    public function test_client_can_view_escaped_personal_details_and_profile_navigation(): void
    {
        $user = User::factory()->create(['full_name' => '<script>client</script>', 'phone' => '0771234567', 'address' => 'My Address']);
        User::factory()->create(['full_name' => 'Unrelated Secret Person', 'email' => 'private@example.test']);
        $this->actingAs($user)->get(route('client.profile.show'))->assertOk()
            ->assertSee($user->full_name)->assertDontSee($user->full_name, false)
            ->assertSee('My Address')->assertSee('0771234567')->assertSee('Cancel')
            ->assertSee(route('client.profile.update'))->assertDontSee('private@example.test');
        $this->get(route('client.dashboard'))->assertOk()->assertSee(route('client.profile.show'));
        $this->get('/client/profile/999')->assertNotFound();
    }

    public function test_client_updates_only_self_with_unchanged_email_without_password(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $otherBefore = $other->fresh()->getAttributes();
        $password = $user->password;
        $response = $this->actingAs($user)->patch(route('client.profile.update'), $this->details($user));
        $response->assertRedirect(route('client.profile.show'));
        $this->followRedirects($response)->assertOk()->assertSee('Profile updated.')->assertSee('Updated Client');
        $this->assertSame('Updated Client', $user->fresh()->full_name);
        $this->assertSame('0771234567', $user->fresh()->phone);
        $this->assertSame('Galle, Sri Lanka', $user->fresh()->address);
        $this->assertSame($password, $user->fresh()->password);
        $this->assertSame('client', $user->fresh()->role);
        $this->assertSame($otherBefore, $other->fresh()->getAttributes());
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_email_change_requires_current_password_and_preserves_login(): void
    {
        $user = User::factory()->create(['password' => 'ProfilePass123!']);
        $before = $user->fresh()->getAttributes();
        $this->actingAs($user);
        foreach ([[], ['current_password' => 'wrong']] as $credentials) {
            $this->patchJson(route('client.profile.update'), $this->details($user, ['email' => 'new@example.test', ...$credentials]))
                ->assertUnprocessable()->assertJsonValidationErrors('current_password');
            $this->assertSame($before, $user->fresh()->getAttributes());
        }
        $response = $this->patch(route('client.profile.update'), $this->details($user, ['email' => 'new@example.test', 'current_password' => 'ProfilePass123!']));
        $response->assertRedirect(route('client.profile.show'));
        $this->followRedirects($response)->assertOk()->assertSee('new@example.test');
        $this->assertSame($before['password'], $user->fresh()->password);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post('/login', ['email' => $before['email'], 'password' => 'ProfilePass123!'])->assertSessionHasErrors('email');
        $login = $this->post('/login', ['email' => 'new@example.test', 'password' => 'ProfilePass123!']);
        $login->assertRedirect(route('client.dashboard'));
        $this->followRedirects($login)->assertOk();
    }

    public function test_another_accounts_email_cannot_be_used(): void
    {
        $user = User::factory()->create(['password' => 'ProfilePass123!']);
        $other = User::factory()->create();
        $before = $user->fresh()->getAttributes();
        $this->actingAs($user)->patchJson(route('client.profile.update'), $this->details($user, ['email' => $other->email, 'current_password' => 'ProfilePass123!']))
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertSame($before, $user->fresh()->getAttributes());
    }

    public function test_an_email_claimed_after_validation_returns_an_error_without_overwriting_the_profile(): void
    {
        $user = User::factory()->create(['password' => 'ProfilePass123!']);
        $other = User::factory()->create();
        $before = $user->fresh()->getAttributes();
        User::updating(function (User $updating) use ($user, $other) {
            if ($updating->id === $user->id && $updating->email === 'claimed@example.test') {
                $other->update(['email' => 'claimed@example.test']);
            }
        });
        $this->actingAs($user)->patchJson(route('client.profile.update'), $this->details($user, [
            'email' => 'claimed@example.test', 'current_password' => 'ProfilePass123!',
        ]))->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertSame($before, $user->fresh()->getAttributes());
        $this->assertSame('claimed@example.test', $other->fresh()->email);
    }

    public static function invalidFields(): array
    {
        return [
            ['full_name', ['bad']], ['full_name', ''], ['full_name', str_repeat('x', 256)],
            ['email', ['bad']], ['email', 'bad-email'], ['email', ''],
            ['phone', ['bad']], ['phone', str_repeat('1', 21)],
            ['address', ['bad']], ['address', str_repeat('a', 5001)],
            ['current_password', ['bad']],
            ['role', 'photographer'], ['password', 'DifferentPass123!'], ['id', 123],
            ['user_id', 123], ['client_id', 123], ['photographer_id', 123],
            ['email_verified_at', '2026-01-01'], ['remember_token', 'forged'], ['created_at', '2026-01-01'],
        ];
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_or_protected_fields_leave_the_user_unchanged(string $field, mixed $value): void
    {
        $user = User::factory()->create();
        $before = $user->fresh()->getAttributes();
        $this->actingAs($user)->patchJson(route('client.profile.update'), $this->details($user, [$field => $value]))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame($before, $user->fresh()->getAttributes());
    }

    public function test_malformed_validation_redirect_is_renderable_and_never_echoes_password(): void
    {
        $user = User::factory()->create();
        $form = route('client.profile.show');
        $response = $this->actingAs($user)->from($form)->patch(route('client.profile.update'), $this->details($user, ['full_name' => ['bad'], 'current_password' => 'NotThePassword123!']));
        $response->assertRedirect($form);
        $this->followRedirects($response)->assertOk()->assertSee('data-validation-summary', false)->assertDontSee('NotThePassword123!');
        $this->assertSame($user->full_name, $user->fresh()->full_name);
    }

    public function test_optional_contact_fields_can_be_cleared_and_cancel_does_not_write(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->patch(route('client.profile.update'), $this->details($user, ['phone' => null, 'address' => null]))->assertRedirect();
        $this->assertNull($user->fresh()->phone);
        $this->assertNull($user->fresh()->address);
        $before = $user->fresh()->getAttributes();
        $this->get(route('client.profile.show'))->assertOk()->assertSee('Cancel');
        $this->assertSame($before, $user->fresh()->getAttributes());
    }

    public function test_profile_updates_require_real_csrf_token(): void
    {
        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        $user = User::factory()->create();
        $before = $user->fresh()->getAttributes();
        $this->actingAs($user)->withSession(['_token' => 'valid-profile-token']);
        foreach ([[], ['_token' => 'wrong']] as $token) {
            $this->patch(route('client.profile.update'), $this->details($user, $token))->assertStatus(419);
        }
        $this->assertSame($before, $user->fresh()->getAttributes());
        $page = $this->get(route('client.profile.show'))->assertOk();
        preg_match('/name="_token" value="([^"]+)"/', $page->getContent(), $token);
        $this->patch(route('client.profile.update'), $this->details($user, ['_token' => $token[1]]))->assertRedirect(route('client.profile.show'));
        $this->assertSame('Updated Client', $user->fresh()->full_name);
    }
}
