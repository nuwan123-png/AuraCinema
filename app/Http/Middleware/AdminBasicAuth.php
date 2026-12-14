<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class AdminBasicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = (string) config('auracinema.admin_user');
        $hash = (string) config('auracinema.admin_password_hash');

        if ($user === '' || $hash === '') {
            abort(503, 'Admin is not configured.');
        }

        if (config('auracinema.admin_require_https') && app()->isProduction() && ! $request->isSecure()) {
            abort(403, 'Admin requires HTTPS.');
        }

        // Too many wrong admin passwords from this address: refuse it for a while (even the right password).
        $lockKey = 'admin-login|'.$request->ip();
        $maxAttempts = max(1, (int) config('auracinema.admin_max_attempts', 3));
        if (RateLimiter::tooManyAttempts($lockKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($lockKey);

            return response('Too many wrong admin passwords. Try again in '.max(1, (int) ceil($seconds / 60)).' minute(s).', 429, [
                'Retry-After' => $seconds,
            ]);
        }

        $userOk = hash_equals($user, (string) $request->getUser());
        // Always run the hash check so timing does not reveal whether the username was right.
        $passOk = Hash::check((string) $request->getPassword(), $hash);

        if (! ($userOk && $passOk)) {
            // A browser's first request carries no password at all: only count real wrong guesses.
            if ($request->getUser() !== null || $request->getPassword() !== null) {
                RateLimiter::hit($lockKey, max(1, (int) config('auracinema.login_lock_minutes', 15)) * 60);
            }

            return response('Authentication required.', 401, [
                'WWW-Authenticate' => 'Basic realm="AuraCinema Admin", charset="UTF-8"',
            ]);
        }

        RateLimiter::clear($lockKey);

        // UI hint only (shows Edit / Add buttons in this browser). The routes stay protected by the check above.
        Cookie::queue('aura_admin', '1', 60 * 24 * 30);
        

        session(['is_admin' => true]);
        return $next($request);
    }
}