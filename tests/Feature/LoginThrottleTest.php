<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    private const TOO_MANY = 'Too many attempts. Please wait a minute and try again.';

    protected function setUp(): void
    {
        parent::setUp();

        // The 3-wrong-passwords account lock (see LoginLockoutTest) would trigger before these per-minute
        // limits, so switch it off here to keep testing the throttle on its own.
        config(['auracinema.login_max_attempts' => 1000]);
    }

    public function test_api_login_is_blocked_after_five_wrong_passwords_for_one_email(): void
    {
        User::factory()->create(['email' => 'victim@aura.lk']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/user/login', ['email' => 'victim@aura.lk', 'password' => 'wrong'])->assertStatus(422);
        }

        $this->postJson('/api/v1/user/login', ['email' => 'victim@aura.lk', 'password' => 'wrong'])
            ->assertStatus(429)->assertJsonPath('message', self::TOO_MANY);

        // Even the right password waits for the minute to pass.
        $this->postJson('/api/v1/user/login', ['email' => 'victim@aura.lk', 'password' => 'password'])->assertStatus(429);
    }

    public function test_the_block_is_per_email_so_other_people_can_still_sign_in(): void
    {
        User::factory()->create(['email' => 'victim@aura.lk']);
        User::factory()->create(['email' => 'other@aura.lk']);

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/v1/user/login', ['email' => 'victim@aura.lk', 'password' => 'wrong']);
        }

        $this->postJson('/api/v1/user/login', ['email' => 'other@aura.lk', 'password' => 'password'])->assertOk();
    }

    public function test_the_email_limit_ignores_upper_and_lower_case(): void
    {
        User::factory()->create(['email' => 'victim@aura.lk']);

        foreach (['victim@aura.lk', 'VICTIM@aura.lk', 'Victim@Aura.lk', 'victim@AURA.lk', 'vICTIM@aura.lk'] as $email) {
            $this->postJson('/api/v1/user/login', ['email' => $email, 'password' => 'wrong']);
        }

        $this->postJson('/api/v1/user/login', ['email' => 'victim@aura.lk', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_website_login_shows_a_friendly_message_when_blocked(): void
    {
        User::factory()->create(['email' => 'victim@aura.lk']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/user/login', ['email' => 'victim@aura.lk', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->post('/user/login', ['email' => 'victim@aura.lk', 'password' => 'wrong'])
            ->assertRedirect()->assertSessionHasErrors(['email' => self::TOO_MANY]);
    }

    public function test_registration_is_limited_per_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/user/register', [
                'name' => 'User '.$i, 'email' => "user{$i}@aura.lk", 'password' => 'secret123',
            ])->assertCreated();
        }

        $this->postJson('/api/v1/user/register', [
            'name' => 'Spam', 'email' => 'spam@aura.lk', 'password' => 'secret123',
        ])->assertStatus(429);
    }
}
