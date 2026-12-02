<?php

namespace Tests\Feature;

use App\Models\MovieRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The public "Request a movie" form. */
class MovieRequestFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_visitor_can_send_a_request(): void
    {
        $this->post('/request', ['title' => 'Avatar 3', 'note' => 'please add'])->assertRedirect(route('home'));

        $this->assertDatabaseHas('movie_requests', ['title' => 'Avatar 3']);
    }

    public function test_title_is_required(): void
    {
        $this->post('/request', ['title' => ''])->assertSessionHasErrors('title');
        $this->assertSame(0, MovieRequest::count());
    }

    public function test_bots_that_fill_the_hidden_field_are_ignored(): void
    {
        $this->post('/request', ['title' => 'Spam', 'website' => 'http://spam.example'])->assertSessionHasErrors('website');
        $this->assertSame(0, MovieRequest::count());
    }

    public function test_the_form_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/request', ['title' => "Film {$i}"]);
        }

        $this->post('/request', ['title' => 'One too many'])->assertStatus(429);
    }
}
