<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Watchlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Mobile app "My List" (favourites). All routes require a Sanctum user token.
 * The movie details are taken from our own database, not trusted from the app.
 */
class WatchlistController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = Watchlist::where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(200)
            ->get();

        return response()->json(['data' => $items]);
    }

    public function check(Request $request, int $movieId): JsonResponse
    {
        $exists = Watchlist::where('user_id', $request->user()->id)
            ->where('movie_id', $movieId)
            ->exists();

        return response()->json(['in_watchlist' => $exists]);
    }

    public function toggle(Request $request): JsonResponse
    {
        $data = $request->validate([
            'movie_id'   => ['required', 'integer', 'exists:movies,id'],
            'title'      => ['nullable', 'string', 'max:255'],
            'poster_url' => ['nullable', 'string', 'max:2048'],
            'type'       => ['nullable', 'string', 'max:50'],
            'year'       => ['nullable', 'string', 'max:10'],
        ]);

        $userId = $request->user()->id;

        $existing = Watchlist::where('user_id', $userId)
            ->where('movie_id', $data['movie_id'])
            ->first();

        if ($existing) {
            $existing->delete();

            return response()->json(['in_watchlist' => false, 'message' => 'Removed from watchlist']);
        }

        $movie = Movie::findOrFail($data['movie_id']);

        Watchlist::create([
            'user_id'    => $userId,
            'movie_id'   => $movie->id,
            'title'      => $movie->title,
            'poster_url' => $movie->poster_url ?: ($data['poster_url'] ?? null),
            'type'       => $movie->type ?: ($data['type'] ?? 'movie'),
            'year'       => $movie->display_year ?: ($data['year'] ?? null),
        ]);

        return response()->json(['in_watchlist' => true, 'message' => 'Added to watchlist']);
    }

    public function destroy(Request $request, int $movieId): JsonResponse
    {
        Watchlist::where('user_id', $request->user()->id)
            ->where('movie_id', $movieId)
            ->delete();

        return response()->json(['in_watchlist' => false, 'message' => 'Removed']);
    }
}
