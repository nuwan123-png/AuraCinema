<?php

namespace App\Http\Middleware;

use App\Services\PaymentTimeoutService;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class CheckoutConcurrencyLimit
{
    public function handle(Request $request, Closure $next, ?int $maxConcurrent = null): Response
    {
        $limit = $maxConcurrent ?? (int) config('auracinema_checkout.max_concurrent_pending', 10);
        $table = PaymentTimeoutService::resolvePaymentsTable();

        if (! $table) {
            return $next($request);
        }

        $lock = Cache::lock('auracinema:checkout_concurrency_lock', 5);

        try {
            $lock->block(3);

            $query = DB::table($table)->where('status', 'pending');

            if (Schema::hasColumn($table, 'expires_at')) {
                $query->where(function ($q) {
                    $q->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
                });
            }

            // Do not block the current user's own pending checkout
            if ($request->user() && Schema::hasColumn($table, 'user_id')) {
                $query->where('user_id', '!=', $request->user()->id);
            }

            $activeCount = $query->count();

            if ($activeCount >= $limit) {
                return $this->busyResponse($request);
            }
        } catch (LockTimeoutException $e) {
            return $this->busyResponse($request);
        } finally {
            optional($lock)->release();
        }

        return $next($request);
    }

    private function busyResponse(Request $request): Response
    {
        $message = 'Checkout is currently busy (max active sessions reached). Please try again in a few seconds.';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message], 429)
                ->header('Retry-After', '15')
                ->header('Cache-Control', 'no-store, private');
        }

        return redirect()
            ->route('plans')
            ->with('error', $message)
            ->withErrors(['checkout' => $message]);
    }
}
