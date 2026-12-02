<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EditProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    // ---------- website ----------

    public function test_guests_cannot_open_the_edit_page(): void
    {
        $this->get('/user/profile/edit')->assertRedirect(route('user.auth'));
        $this->put('/user/profile', ['name' => 'x'])->assertRedirect(route('user.auth'));
    }

    public function test_edit_page_shows_current_details(): void
    {
        $user = User::factory()->create(['name' => 'Nimal', 'bio' => 'Loves thrillers']);

        $this->actingAs($user)->get('/user/profile/edit')
            ->assertOk()->assertSee('Nimal')->assertSee('Loves thrillers')->assertSee('Upload photo');
    }

    public function test_name_and_bio_can_be_changed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/user/profile', ['name' => '  Kamal  ', 'bio' => 'Weekend binge-watcher'])
            ->assertRedirect(route('user.profile'));

        $user->refresh();
        $this->assertSame('Kamal', $user->name);
        $this->assertSame('Weekend binge-watcher', $user->bio);
    }

    public function test_empty_bio_is_stored_as_null_and_name_is_required(): void
    {
        $user = User::factory()->create(['bio' => 'old']);

        $this->actingAs($user)->put('/user/profile', ['name' => 'Same', 'bio' => ''])->assertRedirect();
        $this->assertNull($user->fresh()->bio);

        $this->actingAs($user)->from('/user/profile/edit')->put('/user/profile', ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_bio_longer_than_160_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/user/profile', ['name' => 'A', 'bio' => str_repeat('x', 161)])
            ->assertSessionHasErrors('bio');
    }

    public function test_uploading_a_picture_saves_a_square_webp_and_shows_it(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/user/profile', [
            'name'   => $user->name,
            'avatar' => UploadedFile::fake()->image('me.jpg', 800, 500),
        ])->assertRedirect(route('user.profile'));

        $user->refresh();
        $this->assertStringStartsWith('avatars/u'.$user->id.'-', $user->avatar);
        Storage::disk('public')->assertExists($user->avatar);

        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($user->avatar));
        $this->assertSame($w, $h);
        $this->assertLessThanOrEqual(256, $w);

        $this->actingAs($user)->get('/user/profile')->assertOk()->assertSee($user->avatar, false);
    }

    public function test_a_new_picture_replaces_and_deletes_the_old_one(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put('/user/profile', ['name' => 'A', 'avatar' => UploadedFile::fake()->image('a.png', 300, 300)]);
        $first = $user->fresh()->avatar;

        $this->actingAs($user)->put('/user/profile', ['name' => 'A', 'avatar' => UploadedFile::fake()->image('b.png', 300, 300)]);
        $second = $user->fresh()->avatar;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_remove_photo_deletes_the_file(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put('/user/profile', ['name' => 'A', 'avatar' => UploadedFile::fake()->image('a.png', 300, 300)]);
        $path = $user->fresh()->avatar;

        $this->actingAs($user)->put('/user/profile', ['name' => 'A', 'remove_avatar' => '1'])->assertRedirect();

        $this->assertNull($user->fresh()->avatar);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_only_real_pictures_are_accepted(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/user/profile', ['name' => 'A', 'avatar' => UploadedFile::fake()->create('virus.php', 10, 'text/x-php')])
            ->assertSessionHasErrors('avatar');
        $this->actingAs($user)->put('/user/profile', ['name' => 'A', 'avatar' => UploadedFile::fake()->create('big.jpg', 5000, 'image/jpeg')])
            ->assertSessionHasErrors('avatar');

        $this->assertNull($user->fresh()->avatar);
    }

    public function test_password_change_needs_the_current_password_and_eight_characters(): void
    {
        $user = User::factory()->create(); // password is "password"

        $this->actingAs($user)->put('/user/profile/password', [
            'current_password' => 'wrong', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->actingAs($user)->put('/user/profile/password', [
            'current_password' => 'password', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrorsIn('password', 'password');

        $this->actingAs($user)->put('/user/profile/password', [
            'current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertRedirect(route('user.profile.edit'));

        $this->assertTrue(Hash::check('newpassword1', $user->fresh()->password));
    }

    // ---------- mobile API ----------

    public function test_api_requires_login(): void
    {
        $this->getJson('/api/v1/user/profile')->assertUnauthorized();
        $this->putJson('/api/v1/user/profile', ['name' => 'x'])->assertUnauthorized();
        $this->postJson('/api/v1/user/avatar')->assertUnauthorized();
    }

    public function test_api_shows_and_updates_the_profile(): void
    {
        $user = User::factory()->create(['name' => 'Old', 'bio' => null]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/user/profile')->assertOk()
            ->assertJsonPath('user.name', 'Old')->assertJsonPath('user.avatar_url', null);

        $this->putJson('/api/v1/user/profile', ['name' => 'New', 'bio' => 'Hello'])->assertOk()
            ->assertJsonPath('user.name', 'New')->assertJsonPath('user.bio', 'Hello');

        $this->putJson('/api/v1/user/profile', ['name' => ''])->assertStatus(422);
    }

    public function test_api_avatar_upload_and_remove(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/user/avatar', ['avatar' => UploadedFile::fake()->image('me.png', 500, 700)])
            ->assertOk();
        $this->assertNotNull($response->json('user.avatar_url'));
        $path = $user->fresh()->avatar;
        Storage::disk('public')->assertExists($path);

        $this->postJson('/api/v1/user/avatar', ['avatar' => UploadedFile::fake()->create('x.txt', 5, 'text/plain')])
            ->assertStatus(422);

        $this->deleteJson('/api/v1/user/avatar')->assertOk()->assertJsonPath('user.avatar_url', null);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_api_password_change_signs_out_other_devices_but_not_this_one(): void
    {
        $user = User::factory()->create();
        $mine = $user->createToken('phone')->plainTextToken;
        $user->createToken('old-tablet');
        $this->assertSame(2, $user->tokens()->count());

        $this->withHeader('Authorization', 'Bearer '.$mine)->putJson('/api/v1/user/password', [
            'current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertOk();

        $this->assertSame(1, $user->tokens()->count());
        $this->assertTrue(Hash::check('newpassword1', $user->fresh()->password));
    }

    public function test_api_password_change_rejects_wrong_current_password(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/user/password', [
            'current_password' => 'nope', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertStatus(422);
    }

    public function test_login_returns_the_picture_and_bio_for_the_app(): void
    {
        $user = User::factory()->create(['email' => 'a@b.lk', 'bio' => 'Hi']);

        $this->postJson('/api/v1/user/login', ['email' => 'a@b.lk', 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.bio', 'Hi')->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'bio', 'avatar_url']]);
    }
}
