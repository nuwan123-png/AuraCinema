<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use App\Models\Watchlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebWatchlistTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_requires_login(): void
    {
        $movie = Movie::create(['title' => 'Film']);

        $this->post('/user/watchlist/toggle', ['movie_id' => $movie->id])->assertRedirect(route('user.auth'));
        $this->assertDatabaseCount('watchlists', 0);
    }

    public function test_guests_are_sent_to_sign_in_instead_of_an_error(): void
    {
        $this->get('/user/profile')->assertRedirect(route('user.auth'));
    }

    public function test_toggle_adds_then_removes_and_profile_lists_it(): void
    {
        $user = User::factory()->create();
        $movie = Movie::create(['title' => 'Fav Film', 'year' => 2025]);

        $this->actingAs($user)->post('/user/watchlist/toggle', ['movie_id' => $movie->id])->assertRedirect();
        $this->assertDatabaseHas('watchlists', ['user_id' => $user->id, 'movie_id' => $movie->id, 'title' => 'Fav Film']);

        $this->actingAs($user)->get('/user/profile')->assertOk()->assertSee('My Watchlist')->assertSee('Fav Film');

        $this->actingAs($user)->post('/user/watchlist/toggle', ['movie_id' => $movie->id])->assertRedirect();
        $this->assertDatabaseCount('watchlists', 0);
    }

    public function test_title_comes_from_our_database(): void
    {
        $user = User::factory()->create();
        $movie = Movie::create(['title' => 'Real Title']);

        $this->actingAs($user)->post('/user/watchlist/toggle', ['movie_id' => $movie->id, 'title' => 'Hacked']);

        $this->assertDatabaseHas('watchlists', ['movie_id' => $movie->id, 'title' => 'Real Title']);
    }

    public function test_one_users_list_is_not_visible_to_another(): void
    {
        $movie = Movie::create(['title' => 'Private Pick']);
        $owner = User::factory()->create();
        Watchlist::create(['user_id' => $owner->id, 'movie_id' => $movie->id, 'title' => 'Private Pick']);

        $this->actingAs(User::factory()->create())->get('/user/profile')->assertOk()->assertDontSee('Private Pick');
    }

    public function test_movie_page_shows_the_button_to_logged_in_users(): void
    {
        $movie = Movie::create(['title' => 'Button Film']);

        $this->actingAs(User::factory()->create())->get("/movies/{$movie->id}")
            ->assertOk()->assertSee('Add to Watchlist');
    }
}
