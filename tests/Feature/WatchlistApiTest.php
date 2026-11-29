<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WatchlistApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_watchlist_requires_login(): void
    {
        $this->getJson('/api/v1/watchlist')->assertUnauthorized();
        $this->postJson('/api/v1/watchlist/toggle', ['movie_id' => 1])->assertUnauthorized();
    }

    public function test_toggle_adds_then_removes_and_check_reflects_it(): void
    {
        $user = User::factory()->create();
        $movie = Movie::create(['title' => 'Fav Film', 'year' => 2025]);
        Sanctum::actingAs($user);

        $this->getJson("/api/v1/watchlist/check/{$movie->id}")->assertOk()->assertJson(['in_watchlist' => false]);

        $this->postJson('/api/v1/watchlist/toggle', ['movie_id' => $movie->id])
            ->assertOk()->assertJson(['in_watchlist' => true]);
        $this->getJson("/api/v1/watchlist/check/{$movie->id}")->assertJson(['in_watchlist' => true]);
        $this->getJson('/api/v1/watchlist')->assertOk()
            ->assertJsonPath('data.0.movie_id', $movie->id)
            ->assertJsonPath('data.0.title', 'Fav Film');

        $this->postJson('/api/v1/watchlist/toggle', ['movie_id' => $movie->id])
            ->assertOk()->assertJson(['in_watchlist' => false]);
        $this->assertDatabaseCount('watchlists', 0);
    }

    public function test_title_comes_from_our_database_not_the_app(): void
    {
        $movie = Movie::create(['title' => 'Real Title']);
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/watchlist/toggle', ['movie_id' => $movie->id, 'title' => 'Hacked'])->assertOk();

        $this->assertDatabaseHas('watchlists', ['movie_id' => $movie->id, 'title' => 'Real Title']);
    }

    public function test_unknown_movie_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/watchlist/toggle', ['movie_id' => 99999])->assertStatus(422);
    }

    public function test_users_only_see_their_own_list(): void
    {
        $movie = Movie::create(['title' => 'Shared Film']);
        $a = User::factory()->create();
        $b = User::factory()->create();

        Sanctum::actingAs($a);
        $this->postJson('/api/v1/watchlist/toggle', ['movie_id' => $movie->id])->assertOk();

        Sanctum::actingAs($b);
        $this->getJson('/api/v1/watchlist')->assertOk()->assertJson(['data' => []]);
        $this->getJson("/api/v1/watchlist/check/{$movie->id}")->assertJson(['in_watchlist' => false]);
    }
}
