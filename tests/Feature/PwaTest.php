<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Add to Home Screen" support (iPhone / iPad / Android / desktop). */
class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_is_valid_and_complete(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);

        $this->assertIsArray($manifest);
        $this->assertSame('AuraCinema', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertNotEmpty($manifest['theme_color']);
        $this->assertNotEmpty($manifest['background_color']);
    }

    public function test_every_manifest_icon_exists_with_the_declared_size(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);
        $sizes = [];

        foreach ($manifest['icons'] as $icon) {
            $file = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($file);
            [$w, $h] = getimagesize($file);
            $this->assertSame($icon['sizes'], "{$w}x{$h}");
            $sizes[] = $w;
        }

        $this->assertContains(192, $sizes);
        $this->assertContains(512, $sizes);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
    }

    public function test_apple_touch_icon_is_180px(): void
    {
        $file = public_path('images/pwa/apple-touch-icon.png');

        $this->assertFileExists($file);
        $this->assertSame([180, 180], array_slice(getimagesize($file), 0, 2));
    }

    public function test_pages_link_the_manifest_and_the_apple_tags(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('rel="manifest" href="/manifest.json"', false)
            ->assertSee('rel="apple-touch-icon"', false)
            ->assertSee('name="apple-mobile-web-app-capable"', false)
            ->assertSee('apple-mobile-web-app-title', false);
    }

    public function test_ios_hint_is_in_the_page_but_starts_hidden(): void
    {
        $this->get('/')->assertOk()->assertSee('id="auraIosInstall" hidden', false);
    }

    public function test_the_ad_network_service_worker_file_is_left_alone(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertStringContainsString('3nbf4.com', file_get_contents(public_path('sw.js')));
    }
}
