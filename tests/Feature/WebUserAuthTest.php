<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Website register / login / logout / profile. */
class WebUserAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login_for_the_profile(): void
    {
        $this->get('/user/profile')->assertRedirect(route('user.auth'));
    }

    public function test_register_creates_the_account_and_logs_in(): void
    {
        $this->post('/user/register', [
            'name' => 'Kamal',
            'email' => 'kamal@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/');

        $this->assertAuthenticated();
        $user = User::where('email', 'kamal@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertNotSame('secret123', $user->password);
    }

    public function test_register_validation(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/user/register', ['name' => '', 'email' => 'bad', 'password' => '123'])
            ->assertSessionHasErrors(['name', 'email', 'password']);
        $this->post('/user/register', [
            'name' => 'Dup', 'email' => 'taken@example.com',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('email');
        $this->post('/user/register', [
            'name' => 'Mismatch', 'email' => 'm@example.com',
            'password' => 'secret123', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_login_with_right_and_wrong_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('right-pass')]);

        $this->post('/user/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors();
        $this->assertGuest();

        $this->post('/user/login', ['email' => $user->email, 'password' => 'right-pass']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_logged_in_user_can_open_profile_then_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/user/profile')->assertOk();
        $this->actingAs($user)->post('/user/logout');
        $this->assertGuest();
    }

    public function test_logged_in_user_skips_the_login_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/user/auth')->assertRedirect(route('user.profile'));
    }
}
