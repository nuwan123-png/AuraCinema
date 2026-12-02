<?php

namespace Tests\Feature;

use App\Models\Movie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Admin pages must never open without the admin login. */
class AdminProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): array
    {
        config(['auracinema.admin_user' => 'nuwan', 'auracinema.admin_password_hash' => Hash::make('secret-pass')]);

        return ['Authorization' => 'Basic '.base64_encode('nuwan:secret-pass')];
    }

    public function test_guests_are_blocked_from_every_admin_page(): void
    {
        $this->admin(); // admin is configured, but this visitor sends no login
        $movie = Movie::create(['title' => 'Guarded']);

        $this->get('/movies/create')->assertStatus(401);
        $this->get("/movies/{$movie->id}/edit")->assertStatus(401);
        $this->get('/requests')->assertStatus(401);
        $this->get('/admin/stats')->assertStatus(401);
        $this->get('/admin/incomplete')->assertStatus(401);
        $this->post("/movies/{$movie->id}/toggle-hide")->assertStatus(401);
        $this->delete("/movies/{$movie->id}")->assertStatus(401);
        $this->assertDatabaseHas('movies', ['id' => $movie->id]);
    }

    public function test_wrong_password_is_blocked(): void
    {
        $this->admin();

        $this->withHeaders(['Authorization' => 'Basic '.base64_encode('nuwan:wrong')])
            ->get('/movies/create')->assertStatus(401);
    }

    public function test_admin_can_open_the_admin_pages(): void
    {
        $headers = $this->admin();

        $this->withHeaders($headers)->get('/movies/create')->assertOk();
        $this->withHeaders($headers)->get('/requests')->assertOk();
        $this->withHeaders($headers)->get('/admin/stats')->assertOk();
    }

    public function test_admin_can_hide_and_unhide_a_movie(): void
    {
        $headers = $this->admin();
        $movie = Movie::create(['title' => 'Toggle Me']);

        $this->withHeaders($headers)->post("/movies/{$movie->id}/toggle-hide");
        $this->assertTrue((bool) $movie->fresh()->is_hidden);

        $this->withHeaders($headers)->post("/movies/{$movie->id}/toggle-hide");
        $this->assertFalse((bool) $movie->fresh()->is_hidden);
    }
}
