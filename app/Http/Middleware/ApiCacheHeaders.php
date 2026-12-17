<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route usage:
 *   ->middleware('api.cache:public')   // Movies, /ad-free, /incomplete (GET 200 only -> 5m browser / 10m Cloudflare Edge)
 *   ->middleware('api.cache:short')    // /app-config (GET 200 only -> 30s browser / 60s Cloudflare Edge)
 *   ->middleware('api.cache:private')  // Checkout, Payments, Login, Profile, Admin (NEVER cached)
 */
class ApiCacheHeaders
{
    public function handle(Request $request, Closure $next, string $mode = 'private'): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $isCacheableMethod = in_array($request->getMethod(), ['GET', 'HEAD'], true);
        $hasAuth = $request->headers->has('Authorization');

        if ($isCacheableMethod && ! $hasAuth && $response->getStatusCode() === 200) {
            if ($mode === 'public') {
                $maxAge = (int) config('auracinema_checkout.api_public_max_age', 300);
                $sMaxAge = (int) config('auracinema_checkout.api_public_s_maxage', 600);

                $response->headers->remove('Set-Cookie');
                $response->headers->set(
                    'Cache-Control',
                    "public, max-age={$maxAge}, s-maxage={$sMaxAge}, stale-while-revalidate=60"
                );
                $response->headers->set('CDN-Cache-Control', "public, max-age={$sMaxAge}");
                $response->headers->set('Vary', 'Accept-Encoding');

                return $response;
            }

            if ($mode === 'short') {
                $response->headers->remove('Set-Cookie');
                $response->headers->set('Cache-Control', 'public, max-age=30, s-maxage=60');
                $response->headers->set('CDN-Cache-Control', 'public, max-age=60');
                $response->headers->set('Vary', 'Accept-Encoding');

                return $response;
            }
        }

        // Strict no-cache for checkout, payments, auth, admin, user profiles, and mutations
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('CDN-Cache-Control', 'no-store');

        return $response;
    }
}
