<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Watchlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Website "My List". Uses the same watchlists table as the mobile app,
 * so a title added on one shows up on the other. Movie details come from
 * our own database, never from the submitted form.
 */
class WebWatchlistController extends Controller
{
    public function toggle(Request $request)
    {
        $data = $request->validate([
            'movie_id' => ['required', 'integer', 'exists:movies,id'],
        ]);

        $userId = Auth::id();

        $existing = Watchlist::where('user_id', $userId)
            ->where('movie_id', $data['movie_id'])
            ->first();

        if ($existing) {
            $existing->delete();
            $message = 'Removed from your watchlist.';
        } else {
            $movie = Movie::findOrFail($data['movie_id']);

            Watchlist::create([
                'user_id'    => $userId,
                'movie_id'   => $movie->id,
                'title'      => $movie->title,
                'poster_url' => $movie->poster_url,
                'type'       => $movie->type ?: 'movie',
                'year'       => $movie->display_year,
            ]);
            $message = 'Added to your watchlist.';
        }

        if ($request->expectsJson()) {
            return response()->json(['in_watchlist' => ! $existing, 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}
