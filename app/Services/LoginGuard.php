<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Disables sign-in after too many wrong passwords in a row (default: 3 tries -> locked for 15 minutes).
 *
 * - Real accounts: the counter and lock live on the users table (the admin can unlock them).
 * - Unknown e-mail addresses: the same counter lives in the cache, so an attacker cannot tell
 *   whether an account exists from how the lock behaves.
 * While locked, even the CORRECT password is refused.
 */
class LoginGuard
{
    public function maxAttempts(): int
    {
        return max(1, (int) config('auracinema.login_max_attempts', 3));
    }

    public function lockMinutes(): int
    {
        return max(1, (int) config('auracinema.login_lock_minutes', 15));
    }

    /** Seconds until sign-in is allowed again, or 0 when it is allowed now. */
    public function lockedSeconds(string $email): int
    {
        $user = $this->find($email);

        if ($user) {
            if ($user->locked_until === null) {
                return 0;
            }
            if ($user->locked_until->isPast()) {
                // Lock ran out: start fresh.
                $user->forceFill(['locked_until' => null, 'failed_login_attempts' => 0])->save();

                return 0;
            }

            return max(1, (int) now()->diffInSeconds($user->locked_until, false));
        }

        $until = Cache::get($this->lockKey($email));

        return $until && $until > time() ? (int) ($until - time()) : 0;
    }

    /** Count one wrong password. Returns how many tries are left before the lock (0 = just locked). */
    public function fail(string $email): int
    {
        $max = $this->maxAttempts();
        $user = $this->find($email);

        if ($user) {
            $attempts = (int) $user->failed_login_attempts + 1;
            $update = ['failed_login_attempts' => $attempts];
            if ($attempts >= $max) {
                $update['locked_until'] = now()->addMinutes($this->lockMinutes());
            }
            $user->forceFill($update)->save();

            return max(0, $max - $attempts);
        }

        $ttl = $this->lockMinutes() * 60;
        $countKey = $this->countKey($email);
        Cache::add($countKey, 0, $ttl);
        $attempts = (int) Cache::increment($countKey);
        if ($attempts >= $max) {
            Cache::put($this->lockKey($email), time() + $ttl, $ttl);
            Cache::forget($countKey);
        }

        return max(0, $max - $attempts);
    }

    /** A correct password: forget earlier mistakes. */
    public function clear(string $email): void
    {
        $user = $this->find($email);
        if ($user && ($user->failed_login_attempts > 0 || $user->locked_until !== null)) {
            $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();
        }
        Cache::forget($this->countKey($email));
        Cache::forget($this->lockKey($email));
    }

    /** What to tell the person. Never says whether the e-mail exists. */
    public function lockedMessage(int $seconds): string
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return "Too many wrong passwords. Sign-in is disabled for {$minutes} more minute".($minutes === 1 ? '' : 's').'. Try again later.';
    }

    public function wrongMessage(int $triesLeft): string
    {
        if ($triesLeft <= 0) {
            return $this->lockedMessage($this->lockMinutes() * 60);
        }

        return 'Email හෝ Password වැරදියි. '.$triesLeft.' '.($triesLeft === 1 ? 'try' : 'tries').' left before sign-in is disabled.';
    }

    private function find(string $email): ?User
    {
        // LOWER() so "Kamal@Gmail.com" and "kamal@gmail.com" share one counter on every database.
        return User::whereRaw('LOWER(email) = ?', [$this->norm($email)])->first();
    }

    private function norm(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private function countKey(string $email): string
    {
        return 'login-fail-count|'.sha1($this->norm($email));
    }

    private function lockKey(string $email): string
    {
        return 'login-fail-lock|'.sha1($this->norm($email));
    }
}
