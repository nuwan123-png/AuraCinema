<?php

namespace Tests\Feature;

use App\Models\DownloadLog;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Downloads need an account; Free accounts get 2 different titles a month; Premium is unlimited. */
class DownloadGateTest extends TestCase
{
    use RefreshDatabase;

    private function movie(string $title = 'Gate Film', array $extra = []): Movie
    {
        return Movie::create(array_merge([
            'title' => $title, 'type' => 'movie',
            'download_720p' => 'https://files.example/'.str($title)->slug().'-720.mp4',
            'download_480p' => 'https://files.example/'.str($title)->slug().'-480.mp4',
        ], $extra));
    }

    private function premium(): User
    {
        return User::factory()->create(['premium_until' => now()->addDays(10)]);
    }

    public function test_a_guest_is_sent_to_sign_in_and_never_sees_the_file_link(): void
    {
        $movie = $this->movie();

        $this->get("/movies/{$movie->id}/download/720p")->assertRedirect(route('user.auth'));
        $this->assertDatabaseCount('download_logs', 0);
    }

    public function test_the_movie_page_only_contains_gate_addresses_not_real_links(): void
    {
        $movie = $this->movie();

        $this->get("/movies/{$movie->id}")->assertOk()
            ->assertSee("/movies/{$movie->id}/download/720p", false)
            ->assertDontSee('files.example', false);
    }

    public function test_a_free_account_gets_the_file_and_it_is_counted(): void
    {
        $user = User::factory()->create();
        $movie = $this->movie();

        $this->actingAs($user)->get("/movies/{$movie->id}/download/720p")
            ->assertRedirect('https://files.example/gate-film-720.mp4');

        $this->assertDatabaseHas('download_logs', ['user_id' => $user->id, 'movie_id' => $movie->id, 'item' => "{$movie->id}:0"]);
    }

    public function test_the_third_different_movie_is_refused_for_a_free_account(): void
    {
        $user = User::factory()->create();
        $a = $this->movie('Film A');
        $b = $this->movie('Film B');
        $c = $this->movie('Film C');

        $this->actingAs($user)->get("/movies/{$a->id}/download/720p")->assertRedirect();
        $this->actingAs($user)->get("/movies/{$b->id}/download/720p")->assertRedirect();

        $this->actingAs($user)->get("/movies/{$c->id}/download/720p")
            ->assertStatus(403)
            ->assertSee('Free download limit reached')
            ->assertDontSee('files.example', false);

        $this->assertDatabaseMissing('download_logs', ['movie_id' => $c->id]);
    }

    public function test_the_same_movie_again_or_another_quality_does_not_use_another_download(): void
    {
        $user = User::factory()->create();
        $a = $this->movie('Film A');
        $b = $this->movie('Film B');

        $this->actingAs($user)->get("/movies/{$a->id}/download/720p")->assertRedirect();
        $this->actingAs($user)->get("/movies/{$a->id}/download/480p")->assertRedirect();
        $this->actingAs($user)->get("/movies/{$a->id}/download/720p")->assertRedirect();
        $this->actingAs($user)->get("/movies/{$b->id}/download/720p")->assertRedirect();
    }

    public function test_every_series_episode_counts_as_its_own_download(): void
    {
        $user = User::factory()->create();
        $series = Movie::create(['title' => 'Series', 'type' => 'series']);
        $eps = collect([1, 2, 3])->map(fn ($n) => Episode::create([
            'movie_id' => $series->id, 'number' => $n, 'url' => "https://tape.example/e/{$n}", 'download_url' => "https://tape.example/v/{$n}",
        ]));

        $this->actingAs($user)->get("/movies/{$series->id}/download/ep-{$eps[0]->id}")->assertRedirect('https://tape.example/v/1');
        $this->actingAs($user)->get("/movies/{$series->id}/download/ep-{$eps[1]->id}")->assertRedirect();
        $this->actingAs($user)->get("/movies/{$series->id}/download/ep-{$eps[2]->id}")->assertStatus(403);
    }

    public function test_the_free_quota_starts_again_next_month(): void
    {
        $user = User::factory()->create();
        $a = $this->movie('Film A');
        $b = $this->movie('Film B');
        $c = $this->movie('Film C');
        foreach ([$a, $b] as $m) {
            $this->actingAs($user)->get("/movies/{$m->id}/download/720p")->assertRedirect();
        }
        $this->actingAs($user)->get("/movies/{$c->id}/download/720p")->assertStatus(403);

        $this->travelTo(now()->addMonths(1)->startOfMonth()->addDay());

        $this->actingAs($user)->get("/movies/{$c->id}/download/720p")->assertRedirect();
    }

    public function test_lifetime_period_never_resets(): void
    {
        config(['auracinema.plans.free.download_period' => 'lifetime']);
        $user = User::factory()->create();
        $a = $this->movie('Film A');
        $b = $this->movie('Film B');
        $c = $this->movie('Film C');
        $this->actingAs($user)->get("/movies/{$a->id}/download/720p")->assertRedirect();
        $this->actingAs($user)->get("/movies/{$b->id}/download/720p")->assertRedirect();

        $this->travel(400)->days();

        $this->actingAs($user)->get("/movies/{$c->id}/download/720p")->assertStatus(403);
    }

    public function test_premium_is_unlimited(): void
    {
        $user = $this->premium();

        foreach (range(1, 5) as $i) {
            $m = $this->movie("Film {$i}");
            $this->actingAs($user)->get("/movies/{$m->id}/download/720p")->assertRedirect();
        }
        $this->assertSame(5, DownloadLog::where('user_id', $user->id)->count());
    }

    public function test_an_expired_premium_goes_back_to_the_free_limit(): void
    {
        $user = User::factory()->create(['premium_until' => now()->subDay()]);
        $this->assertFalse($user->isPremium());
        $this->assertSame('free', $user->planKey());
    }

    public function test_hidden_movies_and_unknown_keys_are_404(): void
    {
        $user = User::factory()->create();
        $hidden = $this->movie('Hidden', ['is_hidden' => true]);
        $movie = $this->movie('Visible');

        $this->actingAs($user)->get("/movies/{$hidden->id}/download/720p")->assertNotFound();
        $this->actingAs($user)->get("/movies/{$movie->id}/download/1080p")->assertNotFound();
        $this->actingAs($user)->get("/movies/{$movie->id}/download/ep-99999")->assertNotFound();
        $this->assertDatabaseCount('download_logs', 0);
    }

    public function test_an_episode_of_another_movie_cannot_be_reached_through_this_movie(): void
    {
        $user = User::factory()->create();
        $mine = $this->movie('Mine');
        $other = Movie::create(['title' => 'Other', 'type' => 'series']);
        $ep = Episode::create(['movie_id' => $other->id, 'number' => 1, 'url' => 'https://x.example/1']);

        $this->actingAs($user)->get("/movies/{$mine->id}/download/ep-{$ep->id}")->assertNotFound();
    }

    public function test_burst_limit_stops_a_download_bot_even_for_premium(): void
    {
        config(['auracinema.download_rate_per_minute' => 3]);
        $user = $this->premium();
        $movie = $this->movie();

        foreach (range(1, 3) as $i) {
            $this->actingAs($user)->get("/movies/{$movie->id}/download/720p")->assertRedirect();
        }
        $this->actingAs($user)->get("/movies/{$movie->id}/download/720p")->assertStatus(429);
    }

    // ---- mobile app -------------------------------------------------------------------------------

    public function test_app_needs_a_token(): void
    {
        $movie = $this->movie();

        $this->postJson("/api/v1/movies/{$movie->id}/download", ['key' => '720p'])->assertUnauthorized();
    }

    public function test_app_gets_the_link_and_the_remaining_count(): void
    {
        $user = User::factory()->create();
        $movie = $this->movie();

        $this->actingAs($user, 'sanctum')->postJson("/api/v1/movies/{$movie->id}/download", ['key' => '720p'])
            ->assertOk()
            ->assertJsonPath('url', 'https://files.example/gate-film-720.mp4')
            ->assertJsonPath('downloads.used', 1)
            ->assertJsonPath('downloads.remaining', 1);
    }

    public function test_app_gets_403_limit_reached_with_an_upgrade_link(): void
    {
        $user = User::factory()->create();
        foreach (['A', 'B'] as $t) {
            $m = $this->movie("Film {$t}");
            $this->actingAs($user, 'sanctum')->postJson("/api/v1/movies/{$m->id}/download", ['key' => '720p'])->assertOk();
        }
        $third = $this->movie('Film C');

        $response = $this->actingAs($user, 'sanctum')->postJson("/api/v1/movies/{$third->id}/download", ['key' => '720p']);

        $response->assertStatus(403)
            ->assertJsonPath('code', 'limit_reached')
            ->assertJsonPath('downloads.remaining', 0)
            ->assertJsonStructure(['message', 'upgrade_url']);
        $this->assertStringNotContainsString('files.example', $response->getContent());
    }

    public function test_app_premium_is_unlimited_and_plan_endpoint_reports_it(): void
    {
        $user = $this->premium();

        foreach (range(1, 4) as $i) {
            $m = $this->movie("Film {$i}");
            $this->actingAs($user, 'sanctum')->postJson("/api/v1/movies/{$m->id}/download", ['key' => '720p'])->assertOk();
        }

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/user/plan')->assertOk()
            ->assertJsonPath('plan', 'premium')
            ->assertJsonPath('is_premium', true)
            ->assertJsonPath('downloads.unlimited', true);
    }

    public function test_profile_json_carries_the_plan_for_the_app(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/user/profile')->assertOk()
            ->assertJsonPath('user.plan', 'free')
            ->assertJsonPath('user.downloads.limit', 2)
            ->assertJsonPath('user.downloads.remaining', 2);
    }

    public function test_series_json_gives_keys_not_links(): void
    {
        $series = Movie::create(['title' => 'Keyed', 'type' => 'series']);
        $ep = Episode::create(['movie_id' => $series->id, 'number' => 1, 'url' => 'https://tape.example/e/1', 'download_url' => 'https://tape.example/v/1', 'telegram_url' => 'https://t.me/x']);

        $this->getJson("/api/v1/movies/{$series->id}")->assertOk()
            ->assertJsonPath('episodes.0.download_key', "ep-{$ep->id}")
            ->assertJsonPath('episodes.0.telegram_key', "ep-{$ep->id}-tg")
            ->assertJsonPath('episodes.0.download_url', null)
            ->assertJsonPath('episodes.0.telegram_url', null);
    }
}
