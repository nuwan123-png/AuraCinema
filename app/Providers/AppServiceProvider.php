<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\View; // මෙය අලුතින් එක් කර ඇත

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // CloudFront හරහා එන විට පමණක් (X-Forwarded-Proto: https ඇති විට) HTTPS force කිරීම
        if (
            request()->server('HTTP_X_FORWARDED_PROTO') === 'https' ||
            request()->header('X-Forwarded-Proto') === 'https' ||
            request()->isSecure()
        ) {
            URL::forceScheme('https');
        }

        $this->configureRateLimiting();

        // Blade Cache Errors විසඳීම සඳහා Nav Variables Global ලෙස ලබා දීම
        View::share('globalNavGenres', ['Action', 'Adventure', 'Animation', 'Comedy', 'Crime', 'Documentary', 'Drama', 'Horror', 'Mystery', 'Romance', 'Sci-Fi', 'Thriller']);
        View::share('globalNavLanguages', ['Sinhala', 'English', 'Tamil', 'Hindi', 'Malayalam', 'Telugu', 'Korean']);
        View::share('globalNavTypes', ['movie' => 'Movies', 'series' => 'Drama / Series', 'anime' => 'Anime']);
    }

    /**
     * Sign-in / register limits for the website AND the mobile app.
     * Per EMAIL (5 a minute): stops password guessing on one account, and cannot be dodged by faking the IP header.
     * Per IP (30 a minute): stops one machine trying many accounts.
     */
    private function configureRateLimiting(): void
    {
        $tooMany = function (Request $request, array $headers) {
            $message = 'Too many attempts. Please wait a minute and try again.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 429, $headers);
            }

            return back()->withErrors(['email' => $message])->onlyInput('email')->withHeaders($headers);
        };

        RateLimiter::for('user-login', fn (Request $request) => [
            Limit::perMinute(5)->by('login-email|'.Str::lower((string) $request->input('email')))->response($tooMany),
            Limit::perMinute(30)->by('login-ip|'.$request->ip())->response($tooMany),
        ]);

        // Download gate: burst protection per account (and per IP), applied to premium accounts too.
        $tooManyDownloads = function (Request $request, array $headers) {
            $message = 'Too many downloads started at once. Please wait a minute and try again.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 429, $headers)
                : response($message, 429, $headers);
        };

        RateLimiter::for('downloads', fn (Request $request) => [
            Limit::perMinute((int) config('auracinema.download_rate_per_minute', 10))
                ->by('dl-user|'.($request->user()?->id ?? $request->ip()))
                ->response($tooManyDownloads),
            Limit::perMinute(60)->by('dl-ip|'.$request->ip())->response($tooManyDownloads),
        ]);

        // Payments: a person can only send a few receipts per hour (stops spam and double-submits).
        $tooManyPayments = function (Request $request, array $headers) {
            $message = 'Too many payment attempts. Please wait a while and try again, or contact support.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 429, $headers)
                : response($message, 429, $headers);
        };

        RateLimiter::for('payments', fn (Request $request) => [
            Limit::perHour(6)->by('pay-user|'.($request->user()?->id ?? $request->ip()))->response($tooManyPayments),
            Limit::perHour(20)->by('pay-ip|'.$request->ip())->response($tooManyPayments),
        ]);

        RateLimiter::for('payment-view', fn (Request $request) => [
            Limit::perMinute(30)->by('payv-user|'.($request->user()?->id ?? $request->ip()))->response($tooManyPayments),
        ]);

        // Mobile admin login (Flutter): slow down password guessing per IP.
        RateLimiter::for('admin-login', fn (Request $request) => [
            Limit::perMinute(5)->by('admin-login-ip|'.$request->ip()),
            Limit::perHour(30)->by('admin-login-ip-h|'.$request->ip()),
        ]);

        // Every /api/* request (on top of the specific limiters above).
        RateLimiter::for('api', fn (Request $request) => [
            Limit::perMinute(120)->by('api|'.($request->user()?->id ?? $request->ip())),
        ]);

        RateLimiter::for('user-register', fn (Request $request) => [
            Limit::perMinute(5)->by('register-ip|'.$request->ip())->response($tooMany),
        ]);
    }
}
