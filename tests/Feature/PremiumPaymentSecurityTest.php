<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\MovieRequest;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PremiumPaymentSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function adminHeaders(): array
    {
        config(['auracinema.admin_user' => 'nuwan', 'auracinema.admin_password_hash' => Hash::make('secret-pass')]);

        return ['Authorization' => 'Basic '.base64_encode('nuwan:secret-pass')];
    }

    /** A real 1x1 PNG (no GD needed). */
    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('r.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));
    }

    private function pendingPayment(User $user): Payment
    {
        $this->seed(PlanSeeder::class);
        $plan = Plan::where('slug', 'monthly')->first();

        return Payment::create([
            'user_id' => $user->id, 'plan_id' => $plan->id, 'gateway' => 'bank_transfer',
            'amount_cents' => $plan->price_cents, 'currency' => 'LKR', 'status' => 'pending',
            'gateway_reference' => 'ORD-TEST', 'meta' => [],
        ]);
    }

    public function test_plan_prices_are_stored_and_served_in_cents(): void
    {
        $this->seed(PlanSeeder::class);
        $this->assertSame(25000, Plan::where('slug', 'monthly')->value('price_cents'));

        $json = $this->actingAs(User::factory()->create())->getJson('/api/v1/user/plan')->assertOk()->json('plans.premium');
        $this->assertSame(25000, $json['price_monthly_cents']);
        $this->assertSame(250, $json['price_monthly_lkr']);
        $this->assertSame('LKR', $json['currency']);
    }

    public function test_plans_page_shows_formatted_price(): void
    {
        $this->seed(PlanSeeder::class);
        $this->get('/plans')->assertOk()->assertSee('Rs. 250');
    }

    public function test_approving_twice_grants_premium_only_once(): void
    {
        $user = User::factory()->create();
        $payment = $this->pendingPayment($user);

        $this->post("/admin/payments/{$payment->id}/approve", [], $this->adminHeaders())->assertRedirect();
        $first = $user->fresh()->premium_until;

        $this->post("/admin/payments/{$payment->id}/approve", [], $this->adminHeaders())->assertRedirect();

        $this->assertTrue($user->fresh()->isPremium());
        $this->assertEquals($first->timestamp, $user->fresh()->premium_until->timestamp);
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_receipt_upload_rejects_non_images_and_duplicate_pending_requests(): void
    {
        Storage::fake('local');
        config(['filesystems.disks.r2.bucket' => null]);
        $this->seed(PlanSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/plans/monthly/submit-receipt', [
            'receipt' => UploadedFile::fake()->create('evil.php', 10, 'text/x-php'),
        ])->assertSessionHasErrors('receipt');

        $good = fn () => $this->png();
        $this->actingAs($user)->post('/plans/monthly/submit-receipt', ['receipt' => $good(), 'order_ref' => 'ORD-ABC123'])->assertRedirect();
        $this->actingAs($user)->post('/plans/monthly/submit-receipt', ['receipt' => $good()])->assertRedirect();

        $this->assertSame(1, Payment::where('user_id', $user->id)->count());
        $this->assertSame(25000, Payment::first()->amount_cents);
    }

    public function test_order_reference_must_be_plain(): void
    {
        $this->seed(PlanSeeder::class);
        $this->actingAs(User::factory()->create())->post('/plans/monthly/submit-receipt', [
            'receipt' => $this->png(), 'order_ref' => '<script>x</script>',
        ])->assertSessionHasErrors('order_ref');
    }

    public function test_receipt_submissions_are_rate_limited(): void
    {
        Storage::fake('local');
        config(['filesystems.disks.r2.bucket' => null]);
        $this->seed(PlanSeeder::class);
        $user = User::factory()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($user)->post('/plans/monthly/submit-receipt', [])->assertStatus(302);
        }

        $this->actingAs($user)->post('/plans/monthly/submit-receipt', [])->assertStatus(429);
    }

    public function test_security_headers_are_present(): void
    {
        $res = $this->get('/plans')->assertOk();
        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $res->assertHeader('Referrer-Policy');
        $this->assertStringContainsString("object-src 'none'", $res->headers->get('Content-Security-Policy'));
    }

    public function test_cors_does_not_allow_any_origin(): void
    {
        $this->assertNotContains('*', config('cors.allowed_origins'));

        $res = $this->call('OPTIONS', '/api/v1/app-update-status', [], [], [], [
            'HTTP_ORIGIN' => 'https://evil.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);

        $this->assertNotSame('https://evil.example', $res->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('*', $res->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_sidebar_lists_genres_years_and_languages_with_links(): void
    {
        Cache::flush();
        Movie::create(['title' => 'Alpha', 'genre' => 'Action', 'year' => 2024, 'language' => 'Sinhala', 'type' => 'movie']);
        Movie::create(['title' => 'Beta', 'genre' => 'Action', 'year' => 2023, 'language' => 'English', 'type' => 'movie']);
        Movie::create(['title' => 'Hidden', 'genre' => 'Western', 'year' => 1999, 'language' => 'Tamil', 'type' => 'movie', 'is_hidden' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Release year')->assertSee('Languages')
            ->assertSee('genre=Action', false)->assertSee('year=2024', false)->assertSee('language=Sinhala', false)
            ->assertDontSee('genre=Western', false);

        $this->get('/movies?genre=Action')->assertOk()->assertSee('year=2023', false);
    }

    public function test_premium_members_do_not_see_the_banner_ad(): void
    {
        $this->get('/')->assertSee('acceptable.a-ads.com', false);

        $this->actingAs(User::factory()->create(['premium_until' => now()->addDays(3)]))
            ->get('/')->assertDontSee('acceptable.a-ads.com', false);

        config(['auracinema.premium.ad_free' => false]);
        $this->actingAs(User::factory()->create(['premium_until' => now()->addDays(3)]))
            ->get('/')->assertSee('acceptable.a-ads.com', false);
    }

    public function test_premium_requests_are_flagged_priority_and_listed_first(): void
    {
        $this->post('/request', ['title' => 'Free request <b>x</b>'])->assertRedirect();
        RateLimiter::clear('x');
        $premium = User::factory()->create(['premium_until' => now()->addDays(3)]);
        $this->actingAs($premium)->post('/request', ['title' => 'Vip request'])->assertRedirect();

        $this->assertFalse(MovieRequest::where('title', 'Free request x')->firstOrFail()->is_priority);
        $this->assertTrue(MovieRequest::where('title', 'Vip request')->firstOrFail()->is_priority);

        $this->get('/requests', $this->adminHeaders())->assertOk()->assertSeeInOrder(['Vip request', 'Free request x']);
    }
}
