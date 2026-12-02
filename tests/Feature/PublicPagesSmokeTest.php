<?php

namespace Tests\Feature;

use App\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every public page opens. The quickest "is the site alive?" check. */
class PublicPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_open(): void
    {
        foreach (['/', '/movies', '/suggestions', '/request', '/user/auth', '/sitemap.xml', '/robots.txt'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_a_movie_page_opens_and_shows_the_title(): void
    {
        $movie = Movie::create(['title' => 'Smoke Film', 'year' => 2025]);

        $this->get("/movies/{$movie->id}")->assertOk()->assertSee('Smoke Film');
    }

    public function test_hidden_movie_is_not_public(): void
    {
        $movie = Movie::create(['title' => 'Secret Film', 'is_hidden' => true]);

        $this->get("/movies/{$movie->id}")->assertNotFound();
        $this->getJson("/api/v1/movies/{$movie->id}")->assertNotFound();
        $this->get('/')->assertDontSee('Secret Film');
    }

    public function test_unknown_page_gives_404(): void
    {
        $this->get('/this-page-does-not-exist')->assertNotFound();
    }

    public function test_sitemap_lists_visible_movies_only(): void
    {
        $shown = Movie::create(['title' => 'Shown Film']);
        $hidden = Movie::create(['title' => 'Hidden Film', 'is_hidden' => true]);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString("/movies/{$shown->id}", $xml);
        $this->assertStringNotContainsString("/movies/{$hidden->id}", $xml);
    }
}
