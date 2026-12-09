<?php

namespace Tests\Feature;

use App\Models\Episode;
use App\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The movie JSON the mobile app reads (/api/v1/movies/{id}, /api/v1/incomplete). */
class MovieApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_movie_json_has_everything_the_app_needs(): void
    {
        $movie = Movie::create([
            'title' => 'App Film', 'year' => 2025, 'type' => 'movie', 'genre' => 'Action',
            'embed_url' => 'https://embed.example/abc', 'download_720p' => 'https://dl.example/720',
        ]);

        $response = $this->getJson("/api/v1/movies/{$movie->id}");
        $this->assertStringNotContainsString('dl.example', $response->getContent());

        $response->assertOk()
            ->assertJsonStructure([
                'id', 'title', 'description', 'image', 'year', 'type', 'genre', 'language',
                'watch_with_sub', 'embed_url', 'stream_url', 'trailer_url', 'subtitle_url',
                'downloads' => ['480p', '720p', '1080p', 'telegram'],
                'gallery', 'cast_members', 'episodes',
            ])
            ->assertJsonPath('title', 'App Film')
            // The raw link is hidden behind the download gate (see DownloadGateTest).
            ->assertJsonPath('downloads.720p', null)
            ->assertJsonPath('download_options.0.key', '720p');
    }

    public function test_legacy_flag_brings_the_raw_links_back_for_old_apps(): void
    {
        config(['auracinema.legacy_download_urls' => true]);
        $movie = Movie::create(['title' => 'Old App Film', 'type' => 'movie', 'download_720p' => 'https://dl.example/720']);

        $this->getJson("/api/v1/movies/{$movie->id}")->assertOk()
            ->assertJsonPath('downloads.720p', 'https://dl.example/720');
    }

    public function test_series_episodes_come_back_in_order(): void
    {
        $series = Movie::create(['title' => 'My Series', 'type' => 'series']);
        Episode::create(['movie_id' => $series->id, 'number' => 2, 'url' => 'https://e/2']);
        Episode::create(['movie_id' => $series->id, 'number' => 1, 'url' => 'https://e/1']);

        $this->getJson("/api/v1/movies/{$series->id}")->assertOk()
            ->assertJsonPath('episodes.0.number', 1)
            ->assertJsonPath('episodes.1.number', 2);
    }

    public function test_unknown_movie_is_404(): void
    {
        $this->getJson('/api/v1/movies/999999')->assertNotFound();
    }

    public function test_incomplete_list_has_only_visible_unfinished_titles(): void
    {
        Movie::create(['title' => 'Coming Soon', 'trailer_url' => 'https://t.example/x']);
        Movie::create(['title' => 'Hidden Soon', 'is_hidden' => true]);

        $titles = collect($this->getJson('/api/v1/incomplete')->assertOk()->json('data'))->pluck('title');

        $this->assertTrue($titles->contains('Coming Soon'));
        $this->assertFalse($titles->contains('Hidden Soon'));
    }

    public function test_app_config_is_public_and_shaped_right(): void
    {
        $this->getJson('/api/v1/app-config')->assertOk()->assertJsonStructure(['adblock_tutorial']);
    }
}
