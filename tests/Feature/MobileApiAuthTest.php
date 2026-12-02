<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The JSON API the Flutter app uses for accounts (/api/v1/user/...). */
class MobileApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_returns_a_token_and_the_profile(): void
    {
        $this->postJson('/api/v1/user/register', [
            'name' => 'Nimal', 'email' => 'nimal@example.com', 'password' => 'secret1',
        ])->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'bio', 'avatar_url']])
            ->assertJsonPath('user.email', 'nimal@example.com');

        $this->assertDatabaseHas('users', ['email' => 'nimal@example.com']);
    }

    public function test_register_validation(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/v1/user/register', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
        $this->postJson('/api/v1/user/register', ['name' => 'A', 'email' => 'taken@example.com', 'password' => 'secret1'])
            ->assertJsonValidationErrors('email');
        $this->postJson('/api/v1/user/register', ['name' => 'A', 'email' => 'a@example.com', 'password' => '123'])
            ->assertJsonValidationErrors('password');
    }

    public function test_login_gives_a_token_and_a_wrong_password_does_not(): void
    {
        $user = User::factory()->create(['password' => Hash::make('right-pass')]);

        $this->postJson('/api/v1/user/login', ['email' => $user->email, 'password' => 'nope'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/v1/user/login', ['email' => $user->email, 'password' => 'right-pass'])
            ->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'email']]);
    }

    public function test_the_token_opens_protected_routes_and_logout_kills_it(): void
    {
        $user = User::factory()->create(['password' => Hash::make('right-pass')]);
        $token = $this->postJson('/api/v1/user/login', ['email' => $user->email, 'password' => 'right-pass'])->json('token');

        $this->getJson('/api/v1/user/profile')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/v1/user/profile')->assertOk();

        $this->withToken($token)->postJson('/api/v1/user/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_watch_history_needs_login(): void
    {
        $this->getJson('/api/v1/watch-history')->assertUnauthorized();
        $this->postJson('/api/v1/watch-history', [])->assertUnauthorized();
    }

    public function test_app_update_status_is_public(): void
    {
        $this->getJson('/api/v1/app-update-status')->assertOk();
    }
}
