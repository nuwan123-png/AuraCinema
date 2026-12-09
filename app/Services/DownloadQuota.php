<?php

namespace App\Services;

use App\Models\DownloadLog;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Free accounts: N different movies / episodes per month (config auracinema.plans.free).
 * Premium accounts: unlimited. Downloading the SAME movie / episode again never costs another download.
 */
class DownloadQuota
{
    public function limit(): int
    {
        return max(0, (int) config('auracinema.plans.free.download_limit', 2));
    }

    public function isMonthly(): bool
    {
        return config('auracinema.plans.free.download_period', 'month') !== 'lifetime';
    }

    /** Start of the counting window in UTC, or null for "lifetime". */
    private function windowStart(): ?Carbon
    {
        if (! $this->isMonthly()) {
            return null;
        }

        return now(config('auracinema.stats_timezone', 'Asia/Colombo'))
            ->startOfMonth()
            ->setTimezone(config('app.timezone', 'UTC'));
    }

    private function logs(User $user)
    {
        $query = DownloadLog::where('user_id', $user->id);
        if ($start = $this->windowStart()) {
            $query->where('created_at', '>=', $start);
        }

        return $query;
    }

    public static function itemKey(Movie $movie, ?int $episodeId): string
    {
        return $movie->id.':'.($episodeId ?? 0);
    }

    public function used(User $user): int
    {
        return (int) $this->logs($user)->distinct()->count('item');
    }

    /** May this account start this download right now? */
    public function allows(User $user, Movie $movie, ?int $episodeId): bool
    {
        if ($user->isPremium()) {
            return true;
        }

        if ($this->logs($user)->where('item', self::itemKey($movie, $episodeId))->exists()) {
            return true; // same title again: free
        }

        return $this->used($user) < $this->limit();
    }

    public function record(User $user, Movie $movie, ?int $episodeId, string $kind, ?string $ip): void
    {
        DownloadLog::create([
            'user_id' => $user->id,
            'movie_id' => $movie->id,
            'episode_id' => $episodeId,
            'item' => self::itemKey($movie, $episodeId),
            'kind' => mb_substr($kind, 0, 16),
            'ip' => $ip,
        ]);
    }

    /** What the website and the app show: plan, how many used, how many left, when it resets. */
    public function summary(User $user): array
    {
        if ($user->isPremium()) {
            return ['plan' => 'premium', 'unlimited' => true, 'limit' => null, 'used' => $this->used($user), 'remaining' => null, 'period' => null, 'resets_at' => null];
        }

        $used = $this->used($user);
        $resets = null;
        if ($this->isMonthly()) {
            $resets = now(config('auracinema.stats_timezone', 'Asia/Colombo'))->addMonthNoOverflow()->startOfMonth()->toIso8601String();
        }

        return [
            'plan' => 'free',
            'unlimited' => false,
            'limit' => $this->limit(),
            'used' => $used,
            'remaining' => max(0, $this->limit() - $used),
            'period' => $this->isMonthly() ? 'month' : 'lifetime',
            'resets_at' => $resets,
        ];
    }
}
