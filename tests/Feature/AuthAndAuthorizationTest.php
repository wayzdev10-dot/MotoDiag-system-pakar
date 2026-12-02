<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_valid_data_and_password_is_hashed(): void
    {
        $response = $this->post('/register', [
            'name' => 'Rudi Hartono',
            'email' => 'rudi@example.com',
            'phone' => '081234567890',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
            'role' => 'admin', // Must be ignored; cannot self-escalate
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'rudi@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertNotSame('SecretPass123!', $user->password);
        $this->assertTrue(Hash::check('SecretPass123!', $user->password));
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dup@example.com']);

        $response = $this->post('/register', [
            'name' => 'Another User',
            'email' => 'dup@example.com',
            'password' => 'SecretPass123!',
            'password_confirmation' => 'SecretPass123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_succeeds_with_valid_credentials_and_rejects_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'rider@example.com',
            'password' => Hash::make('CorrectPass123!'),
        ]);

        $bad = $this->post('/login', [
            'email' => 'rider@example.com',
            'password' => 'WrongPassword!',
        ]);
        $bad->assertSessionHasErrors('email');
        $this->assertGuest();

        $good = $this->post('/login', [
            'email' => 'rider@example.com',
            'password' => 'CorrectPass123!',
        ]);
        $good->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_guest_cannot_access_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/profile')->assertRedirect(route('login'));
        $this->get('/admin/knowledge-base')->assertRedirect(route('login'));
        $this->getJson('/api/v1/user')->assertStatus(401);
    }

    public function test_role_middleware_enforces_admin_and_expert_only_routes(): void
    {
        $regularUser = User::factory()->create(['role' => User::ROLE_USER]);
        $admin = User::factory()->admin()->create();
        $expert = User::factory()->expert()->create();

        $this->actingAs($regularUser)->get('/admin/knowledge-base')->assertStatus(403);
        $this->actingAs($admin)->get('/admin/knowledge-base')->assertStatus(200);
        $this->actingAs($expert)->get('/admin/knowledge-base')->assertStatus(200);
    }

    public function test_user_can_update_profile_and_password_with_current_password_check(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        $this->actingAs($user)
            ->put('/profile', [
                'name' => 'Updated Rider',
                'email' => 'updated@example.com',
                'phone' => '089988776655',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('Updated Rider', $user->name);
        $this->assertSame('updated@example.com', $user->email);

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'WrongCurrent!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put('/profile/password', [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_api_register_login_user_and_logout_flow(): void
    {
        $reg = $this->postJson('/api/v1/register', [
            'name' => 'API Rider',
            'email' => 'apirider@example.com',
            'password' => 'ApiPass123!',
            'password_confirmation' => 'ApiPass123!',
        ]);
        $reg->assertStatus(201)->assertJsonStructure(['data' => ['user' => ['id', 'email', 'role'], 'token']]);

        $login = $this->postJson('/api/v1/login', [
            'email' => 'apirider@example.com',
            'password' => 'ApiPass123!',
        ]);
        $login->assertStatus(200);
        $token = $login->json('data.token');

        $me = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/user');
        $me->assertStatus(200)->assertJsonPath('data.email', 'apirider@example.com');

        $logout = $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/v1/logout');
        $logout->assertStatus(200);

        // Verify token was revoked in database
        $this->assertDatabaseCount('personal_access_tokens', 1); // only register token remains, login token revoked
    }
}
