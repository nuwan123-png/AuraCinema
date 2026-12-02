<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Support\AdblockTutorial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdblockTutorialTest extends TestCase
{
    use RefreshDatabase;

    public function test_there_is_no_tutorial_until_the_video_is_uploaded(): void
    {
        config(['auracinema.media_disk' => 'public', 'auracinema.adblock_tutorial_url' => null]);
        Storage::fake('public');

        $this->assertNull(AdblockTutorial::get());
        $this->getJson('/api/v1/app-config')->assertOk()->assertJsonPath('adblock_tutorial', null);
    }

    public function test_the_uploaded_video_and_cover_are_found_without_any_setting(): void
    {
        config(['auracinema.media_disk' => 'public', 'auracinema.adblock_tutorial_url' => null]);
        Storage::fake('public')->put('tutorials/adblock-tutorial.mp4', 'video');
        Storage::disk('public')->put('tutorials/adblock-tutorial.jpg', 'img');

        $json = $this->getJson('/api/v1/app-config')->assertOk()->json('adblock_tutorial');

        $this->assertStringEndsWith('/storage/tutorials/adblock-tutorial.mp4', $json['url']);
        $this->assertStringEndsWith('/storage/tutorials/adblock-tutorial.jpg', $json['poster']);
    }

    public function test_on_r2_the_public_bucket_address_is_returned(): void
    {
        config([
            'auracinema.media_disk' => 'r2',
            'auracinema.media_url' => 'https://pub-test.r2.dev/',
            'auracinema.adblock_tutorial_url' => null,
        ]);
        Storage::fake('public');
        Storage::fake('r2')->put('tutorials/adblock-tutorial.mp4', 'video');

        $this->getJson('/api/v1/app-config')
            ->assertOk()
            ->assertJsonPath('adblock_tutorial.url', 'https://pub-test.r2.dev/tutorials/adblock-tutorial.mp4')
            ->assertJsonPath('adblock_tutorial.poster', null);
    }

    public function test_a_custom_address_wins(): void
    {
        config(['auracinema.adblock_tutorial_url' => 'https://example.com/how-to.mp4']);

        $this->getJson('/api/v1/app-config')
            ->assertOk()
            ->assertJsonPath('adblock_tutorial.url', 'https://example.com/how-to.mp4');
    }

    public function test_the_website_pages_do_not_show_the_tutorial(): void
    {
        config(['auracinema.media_disk' => 'public', 'auracinema.adblock_tutorial_url' => null]);
        Storage::fake('public')->put('tutorials/adblock-tutorial.mp4', 'video');
        $movie = Movie::create(['title' => 'Player Film', 'embed_url' => 'https://www.youtube.com/embed/abcdefghijk']);

        // The tutorial is for the mobile app only: the app reads it from /api/v1/app-config.
        $this->get(route('movies.show', $movie))->assertOk()->assertDontSee('data-adblock-open', false);
    }
}
