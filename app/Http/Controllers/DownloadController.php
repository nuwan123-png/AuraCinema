<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Services\DownloadQuota;
use App\Support\DownloadLinks;
use Illuminate\Http\Request;

/**
 * The download gate. Every official download link (website buttons and the mobile app) goes through here:
 *   1. you must be signed in,
 *   2. Free accounts get a few downloads (see config auracinema.plans.free), Premium is unlimited,
 *   3. only then is the real address revealed.
 */
class DownloadController extends Controller
{
    public function __construct(private readonly DownloadQuota $quota) {}

    /** Website: GET /movies/{movie}/download/{key}  ->  redirect to the file, or an upgrade page. */
    public function web(Request $request, Movie $movie, string $key)
    {
        abort_if($movie->is_hidden, 404);

        $link = DownloadLinks::resolve($movie, $key);
        abort_unless($link, 404);

        $user = $request->user();

        if (! $this->quota->allows($user, $movie, $link['episode_id'])) {
            return response()
                ->view('downloads.limit', [
                    'movie' => $movie,
                    'summary' => $this->quota->summary($user),
                    'whatsappUrl' => $this->upgradeUrl($user->email),
                ], 403)
                ->header('Cache-Control', 'no-store, private');
        }

        $this->quota->record($user, $movie, $link['episode_id'], $link['kind'], $request->ip());

        return redirect()->away($link['url'])->header('Cache-Control', 'no-store, private');
    }

    /** Mobile app: POST /api/v1/movies/{movie}/download  {key}  ->  {url, downloads}. */
    public function api(Request $request, Movie $movie)
    {
        abort_if($movie->is_hidden, 404);

        $validated = $request->validate(['key' => ['required', 'string', 'max:40']]);

        $link = DownloadLinks::resolve($movie, $validated['key']);
        if (! $link) {
            return response()->json(['message' => 'That download is not available.', 'code' => 'not_found'], 404);
        }

        $user = $request->user();

        if (! $this->quota->allows($user, $movie, $link['episode_id'])) {
            return response()->json([
                'message' => $this->limitMessage(),
                'code' => 'limit_reached',
                'downloads' => $this->quota->summary($user),
                'upgrade_url' => $this->upgradeUrl($user->email),
            ], 403);
        }

        $this->quota->record($user, $movie, $link['episode_id'], $link['kind'], $request->ip());

        return response()->json([
            'url' => $link['url'],
            'downloads' => $this->quota->summary($user),
        ]);
    }

    private function limitMessage(): string
    {
        $limit = (int) config('auracinema.plans.free.download_limit', 2);
        $period = config('auracinema.plans.free.download_period', 'month') === 'lifetime' ? '' : ' this month';

        return "Free accounts can download {$limit} movies{$period}. Upgrade to Premium for unlimited downloads.";
    }

    /** WhatsApp chat with the owner, pre-filled with the account's e-mail so the plan can be switched on. */
    private function upgradeUrl(?string $email): string
    {
        $text = 'Hi AuraCinema, I want the Premium plan. My account e-mail: '.$email;

        return 'https://wa.me/'.preg_replace('/\D/', '', (string) config('auracinema.whatsapp_number')).'?text='.rawurlencode($text);
    }
}
