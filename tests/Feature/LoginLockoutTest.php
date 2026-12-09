<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** 3 wrong passwords in a row disable sign-in for a while (website, app and admin). */
class LoginLockoutTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'kamal@aura.lk'): User
    {
        return User::factory()->create(['email' => $email, 'password' => Hash::make('right-pass')]);
    }

    public function test_website_locks_after_three_wrong_passwords_even_for_the_right_one(): void
    {
        $user = $this->user();

        for ($i = 0; $i < 3; $i++) {
            $this->post('/user/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->assertTrue($user->fresh()->isLocked());

        $this->post('/user/login', ['email' => $user->email, 'password' => 'right-pass'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_error_says_how_many_tries_are_left(): void
    {
        $user = $this->user();

        $this->post('/user/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('2 tries left', session('errors')->first('email'));

        $this->post('/user/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('1 try left', session('errors')->first('email'));
    }

    public function test_the_lock_ends_after_the_lock_time(): void
    {
        $user = $this->user();
        for ($i = 0; $i < 3; $i++) {
            $this->post('/user/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        $this->assertTrue($user->fresh()->isLocked());

        $this->travel(16)->minutes();

        $this->post('/user/login', ['email' => $user->email, 'password' => 'right-pass']);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, (int) $user->fresh()->failed_login_attempts);
    }

    public function test_a_correct_password_resets_the_counter(): void
    {
        $user = $this->user();

        $this->post('/user/login', ['email' => $user->email, 'password' => 'wrong']);
        $this->post('/user/login', ['email' => $user->email, 'password' => 'wrong']);
        $this->assertSame(2, (int) $user->fresh()->failed_login_attempts);

        $this->post('/user/login', ['email' => $user->email, 'password' => 'right-pass']);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, (int) $user->fresh()->failed_login_attempts);
    }

    public function test_app_login_gets_429_with_a_message_and_retry_time(): void
    {
        $user = $this->user();

        $this->postJson('/api/v1/user/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(422);
        $this->postJson('/api/v1/user/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(422);
        $this->postJson('/api/v1/user/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertStatus(429)->assertJsonPath('code', 'login_locked');

        $this->postJson('/api/v1/user/login', ['email' => $user->email, 'password' => 'right-pass'])
            ->assertStatus(429)
            ->assertJsonStructure(['message', 'code', 'retry_after']);
    }

    public function test_unknown_emails_get_the_same_lock_so_accounts_cannot_be_discovered(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/user/login', ['email' => 'nobody@aura.lk', 'password' => 'x'])
                ->assertStatus($i < 2 ? 422 : 429);
        }
        $this->postJson('/api/v1/user/login', ['email' => 'nobody@aura.lk', 'password' => 'x'])->assertStatus(429);
    }

    public function test_the_lock_is_per_email_and_ignores_letter_case(): void
    {
        $victim = $this->user('victim@aura.lk');
        $other = $this->user('other@aura.lk');

        foreach (['victim@aura.lk', 'VICTIM@aura.lk', 'Victim@Aura.lk'] as $email) {
            $this->postJson('/api/v1/user/login', ['email' => $email, 'password' => 'wrong']);
        }

        $this->assertTrue($victim->fresh()->isLocked());
        $this->postJson('/api/v1/user/login', ['email' => 'other@aura.lk', 'password' => 'right-pass'])->assertOk();
        $this->assertFalse($other->fresh()->isLocked());
    }

    public function test_admin_can_unlock_a_locked_account(): void
    {
        config(['auracinema.admin_user' => 'nuwan', 'auracinema.admin_password_hash' => Hash::make('secret-pass')]);
        $headers = ['Authorization' => 'Basic '.base64_encode('nuwan:secret-pass')];
        $user = $this->user();
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/user/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        $this->assertTrue($user->fresh()->isLocked());

        $this->withHeaders($headers)->post("/admin/users/{$user->id}/unlock")->assertRedirect();

        $this->assertFalse($user->fresh()->isLocked());
        $this->postJson('/api/v1/user/login', ['email' => $user->email, 'password' => 'right-pass'])->assertOk();
    }

    public function test_the_admin_area_refuses_an_address_after_three_wrong_passwords(): void
    {
        config(['auracinema.admin_user' => 'nuwan', 'auracinema.admin_password_hash' => Hash::make('secret-pass')]);
        $bad = ['Authorization' => 'Basic '.base64_encode('nuwan:wrong')];
        $good = ['Authorization' => 'Basic '.base64_encode('nuwan:secret-pass')];

        for ($i = 0; $i < 3; $i++) {
            $this->withHeaders($bad)->get('/requests')->assertStatus(401);
        }

        $this->withHeaders($bad)->get('/requests')->assertStatus(429);
        $this->withHeaders($good)->get('/requests')->assertStatus(429);
    }

    public function test_opening_the_admin_page_without_a_password_does_not_count_as_a_wrong_guess(): void
    {
        config(['auracinema.admin_user' => 'nuwan', 'auracinema.admin_password_hash' => Hash::make('secret-pass')]);

        for ($i = 0; $i < 5; $i++) {
            $this->get('/requests')->assertStatus(401);
        }

        $this->withHeaders(['Authorization' => 'Basic '.base64_encode('nuwan:secret-pass')])
            ->get('/requests')->assertOk();
    }
}
