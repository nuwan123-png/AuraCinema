<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The Free / Premium page and the admin page that switches Premium on. */
class PlansTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): array
    {
        config(['auracinema.admin_user' => 'nuwan', 'auracinema.admin_password_hash' => Hash::make('secret-pass')]);

        return ['Authorization' => 'Basic '.base64_encode('nuwan:secret-pass')];
    }

    public function test_plans_page_is_public_and_shows_both_plans(): void
    {
        $this->get('/plans')->assertOk()
            ->assertSee('Free')->assertSee('Premium')->assertSee('Unlimited downloads');
    }

    public function test_plans_page_shows_the_logged_in_users_remaining_downloads(): void
    {
        $this->actingAs(User::factory()->create())->get('/plans')->assertOk()->assertSee('2</b> of 2 downloads left', false);
    }

    public function test_profile_page_shows_the_plan_card(): void
    {
        $this->actingAs(User::factory()->create())->get('/user/profile')->assertOk()->assertSee('Free plan');
        $this->actingAs(User::factory()->create(['premium_until' => now()->addDays(5)]))->get('/user/profile')->assertOk()->assertSee('Premium plan');
    }

    public function test_free_limit_can_be_changed_from_the_env_config(): void
    {
        config(['auracinema.plans.free.download_limit' => 5]);

        $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/v1/user/plan')->assertOk()
            ->assertJsonPath('downloads.limit', 5)
            ->assertJsonPath('plans.free.download_limit', 5)
            ->assertJsonStructure(['upgrade_url', 'plans' => ['free', 'premium']]);
    }

    public function test_guests_cannot_use_the_admin_users_page(): void
    {
        $this->admin();
        $user = User::factory()->create();

        $this->get('/admin/users')->assertStatus(401);
        $this->post("/admin/users/{$user->id}/premium", ['days' => 30])->assertStatus(401);
        $this->assertFalse($user->fresh()->isPremium());
    }

    public function test_admin_gives_premium_and_extends_it(): void
    {
        $headers = $this->admin();
        $user = User::factory()->create(['email' => 'buyer@aura.lk']);

        $this->withHeaders($headers)->get('/admin/users?q=buyer')->assertOk()->assertSee('buyer@aura.lk');

        $this->withHeaders($headers)->post("/admin/users/{$user->id}/premium", ['days' => 30])->assertRedirect();
        $this->assertTrue($user->fresh()->isPremium());
        $first = $user->fresh()->premium_until;

        $this->withHeaders($headers)->post("/admin/users/{$user->id}/premium", ['days' => 30]);
        $this->assertEqualsWithDelta(60, now()->diffInDays($user->fresh()->premium_until), 1);
        $this->assertTrue($user->fresh()->premium_until->gt($first));
    }

    public function test_admin_can_remove_premium(): void
    {
        $headers = $this->admin();
        $user = User::factory()->create(['premium_until' => now()->addDays(20)]);

        $this->withHeaders($headers)->delete("/admin/users/{$user->id}/premium")->assertRedirect();

        $this->assertFalse($user->fresh()->isPremium());
    }

    public function test_premium_days_must_be_sensible(): void
    {
        $headers = $this->admin();
        $user = User::factory()->create();

        $this->withHeaders($headers)->post("/admin/users/{$user->id}/premium", ['days' => 0])->assertSessionHasErrors('days');
        $this->withHeaders($headers)->post("/admin/users/{$user->id}/premium", ['days' => 99999])->assertSessionHasErrors('days');
    }
}
