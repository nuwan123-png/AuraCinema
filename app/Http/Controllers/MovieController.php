<?php

namespace App\Http\Controllers;

use App\Jobs\OptimizeTrailer;
use App\Models\Episode;
use App\Models\Movie;
use App\Services\MediaOptimizer;
use App\Support\DownloadLinks;
use App\Support\EmbedUrl;
use App\Support\MediaStore;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MovieController extends Controller
{
    private const MAX_GALLERY = 12;

    public function __construct(private MediaOptimizer $media) {}

    private function isAdmin(?Request $request = null): bool
    {
        $req = $request ?? request();
        if (! $req) {
            return false;
        }

        if (filled($req->cookie('aura_admin'))) {
            return true;
        }

        $adminUser = (string) config('auracinema.admin_user', env('ADMIN_USER', ''));
        $adminPassHash = (string) config('auracinema.admin_password_hash', env('ADMIN_PASSWORD_HASH', ''));
        $user = $req->getUser();
        $pass = $req->getPassword();

        if ($adminUser !== '' && $adminPassHash !== '' && $user !== null && $pass !== null) {
            return hash_equals($adminUser, $user) && Hash::check($pass, $adminPassHash);
        }

        return false;
    }

    public function liveSearch(Request $request)
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => [], 'total' => 0]);
        }

        $like = '%'.addcslashes($q, '%_\\').'%';
        $op = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query = Movie::query()
            ->when(! $this->isAdmin($request), fn ($q) => $q->where('is_hidden', false))
            ->where(fn ($w) => $w->where('title', $op, $like)->orWhere('tags', $op, $like));
        $total = (clone $query)->count();

        $items = $query->orderByRaw('CASE WHEN title '.$op.' ? THEN 0 ELSE 1 END', [addcslashes($q, '%_\\').'%'])
            ->latest('id')
            ->limit(6)
            ->get(['id', 'title', 'year', 'type', 'genre', 'language', 'image'])
            ->map(fn (Movie $m) => [
                'title' => $m->title,
                'year' => $m->year,
                'meta' => collect([$m->type_label, $m->genre, $m->language])->filter()->implode(' · '),
                'poster' => $m->image ? $m->poster_url : null,
                'url' => route('movies.show', $m),
            ]);

        return response()->json(['items' => $items, 'total' => $total]);
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', '');
        $genre = (string) $request->query('genre', '');
        $year = (int) $request->query('year', 0);
        $rawLanguage = trim((string) $request->query('language', ''));
        $tag = Movie::normalizeTag((string) $request->query('tag', ''));
        $isAdmin = $this->isAdmin($request);

        $type = array_key_exists($type, config('auracinema.types')) ? $type : '';
        $genre = in_array($genre, config('auracinema.genres'), true) ? $genre : '';

        $language = '';
        if ($rawLanguage !== '') {
            foreach (config('auracinema.languages', []) as $allowedLang) {
                if (strcasecmp($rawLanguage, $allowedLang) === 0) {
                    $language = $allowedLang;
                    break;
                }
            }
        }

        $year = ($year >= 1900 && $year <= 2100) ? $year : 0;

        if ($q !== '' || $type !== '' || $genre !== '' || $year !== 0 || $language !== '' || $tag !== '') {
            $query = Movie::query()
                ->when(! $isAdmin, fn ($q) => $q->where('is_hidden', false))
                ->withCount('episodes');
            $op = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            if ($q !== '') {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('title', $op, $like)->orWhere('tags', $op, $like));
            }
            if ($type !== '') {
                $query->where('type', $type);
            }
            if ($genre !== '') {
                $query->where('genre', $genre);
            }
            if ($language !== '') {
                $langTag = '%,'.addcslashes(Movie::normalizeTag($language), '%_\\').',%';
                $query->where(fn ($w) => $w->where('language', $op, $language)->orWhere('tags', $op, $langTag));
            }
            if ($year !== 0) {
                $query->where('year', $year);
            }
            if ($tag !== '') {
                $query->where('tags', $op, '%,'.addcslashes($tag, '%_\\').',%');
            }

            $heading = $q !== ''
                ? 'Results for “'.$q.'”'
                : collect([
                    $language, $genre, $year ?: null, $tag !== '' ? '#'.$tag : null,
                    $type !== '' ? match ($type) {
                        'movie' => 'Movies', 'series' => 'Drama / Series', default => 'Anime',
                    } : null,
                ])->filter()->implode(' · ');

            return view('movies.browse', [
                'heading' => $heading,
                'results' => $query->latest()->simplePaginate(24)->withQueryString(),
            ]);
        }

        $visibleScope = fn ($query) => $query->when(! $isAdmin, fn ($inner) => $inner->where('is_hidden', false));

        $recent = Movie::withCount('episodes')->tap($visibleScope)->latest()->take(40)->get();

        return view('movies.index', [
            'heroes' => $recent->filter(fn ($m) => $m->image)->take(5)->values(),
            'latest' => $recent->take(20),
            'watchWithSub' => Movie::withCount('episodes')->tap($visibleScope)->where('watch_with_sub', true)->latest()->take(30)->get(),
            'adFreeMovies' => Movie::withCount('episodes')->tap($visibleScope)->where('is_ad_free', true)->latest()->take(30)->get(),
            'withTrailers' => $recent->filter(fn ($m) => $m->isIncomplete())->take(20)->values(),
            'fullMovies' => Movie::withCount('episodes')->tap($visibleScope)->latest()->limit(200)->get(),
        ]);
    }

    public function suggestions(Request $request)
    {
        return view('movies.browse', [
            'heading' => 'Suggestions for you',
            'results' => Movie::withCount('episodes')
                ->when(! $this->isAdmin($request), fn ($q) => $q->where('is_hidden', false))
                ->inRandomOrder()
                ->limit(24)
                ->get(),
        ]);
    }

    public function create()
    {
        return view('movies.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        $data = $this->movieData($validated);

        $created = [];
        $orphans = [];
        try {
            if ($request->hasFile('image')) {
                $data['image'] = $this->media->storePoster($request->file('image'), MediaStore::baseName($validated['title'], $validated['year'] ?? null));
                $created[] = $data['image'];
            }
            if ($request->hasFile('trailer')) {
                $data['trailer_url'] = $this->storeTrailer($request, $validated);
                $created[] = $data['trailer_url'];
            }
            if ($request->hasFile('subtitle_file')) {
                [$subPath, $subUrl] = $this->storeSubtitleFile($request, $validated);
                $data['subtitle_url'] = $subUrl;
                $created[] = $subPath;
            }
            $data['gallery'] = $this->buildGallery($request, $validated, null, $created, $orphans) ?: null;
            $data['cast_members'] = $this->buildCast($request, $validated, null, $created, $orphans) ?: null;

            $movie = DB::transaction(function () use ($data, $validated) {
                $movie = Movie::create($data);
                $this->syncEpisodes($movie, $validated['episodes'] ?? []);
                return $movie;
            });
        } catch (\Throwable $e) {
            array_map([MediaStore::class, 'forget'], $created);
            throw $e;
        }

        if ($request->hasFile('trailer')) {
            OptimizeTrailer::dispatchAfterResponse($movie->id, $data['trailer_url']);
        }

        return redirect()->route('movies.show', $movie)->with('success', 'Movie added.');
    }

    private function storeTrailer(Request $request, array $validated): string
    {
        $ext = strtolower($request->file('trailer')->getClientOriginalExtension());
        $ext = in_array($ext, ['mp4', 'webm', 'mov', 'mkv'], true) ? $ext : 'mp4';
        return $request->file('trailer')->storeAs('trailers', MediaStore::baseName($validated['title'], $validated['year'] ?? null).'.'.$ext, 'public');
    }

    /**
     * Converts uploaded .srt (or .vtt) subtitle into UTF-8 WebVTT (.vtt) and uploads to R2 / public storage.
     *
     * @return array{0: string, 1: string} [storagePath, publicUrl]
     */
    private function storeSubtitleFile(Request $request, array $validated): array
    {
        $file = $request->file('subtitle_file');
        $raw = (string) file_get_contents($file->getRealPath());

        // Strip UTF-8 BOM and normalize line breaks
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $raw = str_replace(["\r\n", "\r"], "\n", trim($raw));

        // Convert .srt timestamps (00:01:23,456) to WebVTT (00:01:23.456)
        if (! str_starts_with(strtoupper($raw), 'WEBVTT')) {
            $raw = preg_replace('/(\d{1,2}:\d{2}:\d{2}),(\d{3})/', '$1.$2', $raw) ?? $raw;
            $raw = "WEBVTT\n\n".$raw."\n";
        } else {
            $raw .= "\n";
        }

        $base = MediaStore::baseName($validated['title'], $validated['year'] ?? null);
        $path = 'subtitles/'.$base.'-si.vtt';

        if (filled(config('filesystems.disks.r2.bucket'))) {
            Storage::disk('r2')->put($path, $raw, [
                'ContentType' => 'text/vtt; charset=utf-8',
            ]);
        } else {
            Storage::disk('public')->put($path, $raw);
        }

        return [$path, MediaStore::url($path)];
    }

    public function incomplete()
    {
        $all = Movie::query()
            ->withCount('episodes')
            ->with('episodes:id,movie_id,number,subtitle_url')
            ->latest('id')
            ->get();

        $movies = $all->filter(fn (Movie $m) => $m->isIncomplete())->values();
        return view('movies.incomplete', ['movies' => $movies, 'total' => $all->count()]);
    }

    public function show(Request $request, Movie $movie)
    {
        if ($movie->is_hidden && ! $this->isAdmin($request)) {
            abort(404);
        }

        $movie->load('episodes');
        return view('movies.show', compact('movie'));
    }

    public function toggleHide(Movie $movie)
    {
        $movie->update([
            'is_hidden' => ! (bool) $movie->is_hidden,
        ]);

        return back()->with(
            'success',
            $movie->is_hidden
                ? 'Movie hidden from public site.'
                : 'Movie is now visible on public site.'
        );
    }

    public function apiAdFree(Request $request)
    {
        $movies = Movie::query()
            ->withCount('episodes')
            ->when(! $this->isAdmin($request), fn ($q) => $q->where('is_hidden', false))
            ->where('is_ad_free', true)
            ->latest('id')
            ->limit(30)
            ->get();

        return response()->json([
            'data' => $movies->map(fn (Movie $m) => [
                'id' => $m->id,
                'title' => $m->title,
                'image' => $m->image,
                'year' => $m->year,
                'type' => $m->type,
                'genre' => $m->genre,
                'language' => $m->language,
                'tags' => $m->tags,
                'watch_with_sub' => (bool) $m->watch_with_sub,
                'is_ad_free' => true,
                'is_completed' => (bool) $m->is_completed,
                'episodes_count' => (int) ($m->episodes_count ?? 0),
                'trailer_embed_url' => $m->trailer_embed_url,
                'trailer_url' => $m->trailer_url,
            ])->values(),
        ]);
    }

    public function apiShow(Request $request, Movie $movie)
    {
        if ($movie->is_hidden && ! $this->isAdmin($request)) {
            abort(404);
        }

        $movie->load(['episodes' => fn ($q) => $q->orderBy('number')]);

        $legacy = (bool) config('auracinema.legacy_download_urls');
        $downloadOptions = collect(DownloadLinks::options($movie))
            ->map(fn ($o) => ['key' => $o['key'], 'label' => $o['label'], 'badge' => $o['badge'], 'direct' => $o['direct']])
            ->when(filled($movie->telegram_url), fn ($c) => $c->push(['key' => 'telegram', 'label' => 'Telegram', 'badge' => 'TG', 'direct' => false]))
            ->values();

        return response()->json([
            'id' => $movie->id,
            'title' => $movie->title,
            'description' => $movie->description,
            'image' => $movie->image,
            'year' => $movie->year,
            'type' => $movie->type,
            'genre' => $movie->genre,
            'language' => $movie->language,
            'watch_with_sub' => (bool) $movie->watch_with_sub,
            'is_ad_free' => (bool) $movie->is_ad_free,
            'is_completed' => (bool) $movie->is_completed,
            'is_hidden' => (bool) $movie->is_hidden,
            'stream_url' => $movie->stream_url,
            'embed_url' => $movie->embed_url,
            'trailer_url' => $movie->trailer_url,
            'trailer_embed_url' => $movie->trailer_embed_url,
            'subtitle_url' => $movie->subtitle_url,
            'downloads' => $legacy ? [
                '480p' => $movie->download_480p,
                '720p' => $movie->download_720p,
                '1080p' => $movie->download_1080p,
                'telegram' => $movie->telegram_url,
            ] : ['480p' => null, '720p' => null, '1080p' => null, 'telegram' => null],
            'download_gate' => true,
            'download_options' => $downloadOptions,
            'gallery' => $movie->gallery ?: [],
            'cast_members' => $movie->cast_members ?: [],
            'episodes' => $movie->episodes->map(fn ($ep) => [
                'id' => $ep->id,
                'number' => $ep->number,
                'url' => $ep->url,
                'subtitle_url' => $ep->subtitle_url,
                'download_url' => $legacy ? $ep->download_url : null,
                'telegram_url' => $legacy ? $ep->telegram_url : null,
                'download_key' => DownloadLinks::episodeUrl($ep) ? 'ep-'.$ep->id : null,
                'telegram_key' => filled($ep->telegram_url) ? 'ep-'.$ep->id.'-tg' : null,
            ])->values(),
        ]);
    }

    public function apiAdminIndex(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = Movie::query()->latest('id');

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($w) use ($like) {
                $w->where('title', 'like', $like)
                    ->orWhere('tags', 'like', $like);
            });
        }

        return response()->json([
            'data' => $query->limit(100)->get([
                'id', 'title', 'type', 'genre', 'year', 'language',
                'tags', 'watch_with_sub', 'is_ad_free', 'is_hidden', 'image',
            ]),
        ]);
    }

    public function apiAdminShow(Movie $movie)
    {
        return response()->json([
            'id' => $movie->id,
            'type' => $movie->type,
            'title' => $movie->title,
            'tags' => $movie->tags,
            'description' => $movie->description,
            'trailer_embed_url' => $movie->trailer_embed_url,
            'watch_with_sub' => (bool) $movie->watch_with_sub,
            'is_ad_free' => (bool) $movie->is_ad_free,
            'is_hidden' => (bool) $movie->is_hidden,
            'stream_url' => $movie->stream_url,
            'embed_url' => $movie->embed_url,
            'download_480p' => $movie->download_480p,
            'download_720p' => $movie->download_720p,
            'download_1080p' => $movie->download_1080p,
            'telegram_url' => $movie->telegram_url,
            'subtitle_url' => $movie->subtitle_url,
            'image' => $movie->image,
        ]);
    }

    public function apiAdminUpdate(Request $request, Movie $movie)
    {
        $data = $request->validate([
            'type' => ['nullable', 'string'],
            'title' => ['required', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'trailer_embed_url' => ['nullable', 'string', 'max:500'],
            'watch_with_sub' => ['nullable', 'boolean'],
            'is_ad_free' => ['nullable', 'boolean'],
            'is_hidden' => ['nullable', 'boolean'],
            'stream_url' => ['nullable', 'string', 'max:500'],
            'embed_url' => ['nullable', 'string', 'max:500'],
            'download_480p' => ['nullable', 'string', 'max:500'],
            'download_720p' => ['nullable', 'string', 'max:500'],
            'download_1080p' => ['nullable', 'string', 'max:500'],
            'telegram_url' => ['nullable', 'string', 'max:500'],
            'subtitle_url' => ['nullable', 'string', 'max:500'],
        ]);

        if (array_key_exists('tags', $data)) {
            $data['tags'] = Movie::normalizeTags($data['tags']);
        }
        if (array_key_exists('embed_url', $data) && filled($data['embed_url'])) {
            $data['embed_url'] = EmbedUrl::normalize($data['embed_url']) ?? $data['embed_url'];
        }
        if (array_key_exists('trailer_embed_url', $data) && filled($data['trailer_embed_url'])) {
            $data['trailer_embed_url'] = EmbedUrl::normalize($data['trailer_embed_url']) ?? $data['trailer_embed_url'];
        }

        $movie->update($data);

        return response()->json([
            'message' => 'Updated',
            'movie' => $this->apiAdminShow($movie)->getData(true),
        ]);
    }

    public function edit(Movie $movie)
    {
        $movie->load('episodes');
        return view('movies.edit', compact('movie'));
    }

    public function update(Request $request, Movie $movie)
    {
        $validated = $this->validated($request);
        $data = $this->movieData($validated, $movie);

        $oldImage = $movie->image;
        $oldTrailer = $movie->trailer_url;
        $created = [];
        $orphans = [];
        $newImage = null;
        $newTrailer = null;

        try {
            if ($request->hasFile('image')) {
                $newImage = $this->media->storePoster($request->file('image'), MediaStore::baseName($validated['title'], $validated['year'] ?? null));
                $data['image'] = $newImage;
                $created[] = $newImage;
            }
            if ($request->hasFile('trailer')) {
                $newTrailer = $this->storeTrailer($request, $validated);
                $data['trailer_url'] = $newTrailer;
                $created[] = $newTrailer;
            }
            if ($request->hasFile('subtitle_file')) {
                [$subPath, $subUrl] = $this->storeSubtitleFile($request, $validated);
                $data['subtitle_url'] = $subUrl;
                $created[] = $subPath;
            }
            $data['gallery'] = $this->buildGallery($request, $validated, $movie, $created, $orphans) ?: null;
            $data['cast_members'] = $this->buildCast($request, $validated, $movie, $created, $orphans) ?: null;

            DB::transaction(function () use ($movie, $data, $validated) {
                $movie->update($data);
                $this->syncEpisodes($movie, $validated['episodes'] ?? []);
            });
        } catch (\Throwable $e) {
            array_map([MediaStore::class, 'forget'], $created);
            throw $e;
        }

        if ($newImage) { $orphans[] = $oldImage; }
        if ($newTrailer) { $orphans[] = $oldTrailer; }
        array_map([MediaStore::class, 'forget'], array_filter($orphans));

        if ($newTrailer) {
            OptimizeTrailer::dispatchAfterResponse($movie->id, $newTrailer);
        }

        return redirect()->route('movies.show', $movie)->with('success', 'Movie updated.');
    }

    public function destroy(Movie $movie)
    {
        $files = array_merge(
            [$movie->image, $movie->trailer_url],
            $movie->gallery ?: [],
            collect($movie->cast_members ?: [])->pluck('photo')->all(),
        );
        $movie->delete();

        foreach (array_filter($files) as $path) {
            MediaStore::forget($path);
        }

        return redirect()->route('movies.index')->with('success', 'Movie deleted.');
    }

    private function buildGallery(Request $request, array $validated, ?Movie $movie, array &$created, array &$orphans): array
    {
        $current = array_values(array_filter((array) ($movie?->gallery ?: []), 'is_string'));
        $remove = array_values(array_intersect((array) ($validated['gallery_remove'] ?? []), $current));
        $keep = array_values(array_diff($current, $remove));
        $files = array_values(array_filter((array) $request->file('gallery_new')));

        if (count($keep) + count($files) > self::MAX_GALLERY) {
            throw ValidationException::withMessages(['gallery_new' => 'A gallery can hold at most '.self::MAX_GALLERY.' pictures.']);
        }

        foreach ($files as $file) {
            $path = $this->media->storeGalleryImage($file, MediaStore::baseName($validated['title'], $validated['year'] ?? null));
            $created[] = $path;
            $keep[] = $path;
        }
        $orphans = array_merge($orphans, $remove);

        return $keep;
    }

    private function buildCast(Request $request, array $validated, ?Movie $movie, array &$created, array &$orphans): array
    {
        $currentPhotos = collect($movie?->cast_members ?: [])->pluck('photo')->filter()->values()->all();
        $kept = [];
        $members = [];

        foreach (($validated['cast'] ?? []) as $key => $row) {
            $photo = null;
            $upload = $request->file("cast.$key.photo");
            $existing = $row['existing_photo'] ?? null;

            if ($upload) {
                $photo = $this->media->storeCastPhoto($upload, MediaStore::baseName($row['name'], null));
                $created[] = $photo;
            } elseif ($existing && in_array($existing, $currentPhotos, true) && ! in_array($existing, $kept, true)) {
                $photo = $existing;
            }

            if ($photo && ! in_array($photo, $created, true)) {
                $kept[] = $photo;
            }
            $members[] = ['name' => trim($row['name']), 'role' => trim((string) ($row['role'] ?? '')), 'photo' => $photo];
        }

        $orphans = array_merge($orphans, array_values(array_diff($currentPhotos, $kept)));

        return $members;
    }

    private function validated(Request $request): array
    {
        $hasEpisodes = $request->boolean('has_episodes');

        $rows = $hasEpisodes
            ? collect($request->input('episodes', []))
                ->filter(fn ($row) => is_array($row) && filled($row['url'] ?? null))
                ->map(function ($row) {
                    if (! empty($row['download_url'])) {
                        $row['download_url'] = str_replace('/e/', '/v/', $row['download_url']);
                    }
                    return $row;
                })
                ->values()
                ->all()
            : [];
        $request->merge(['episodes' => $rows]);

        $castRows = collect($request->input('cast', []))
            ->filter(fn ($row, $key) => is_array($row) && (filled($row['name'] ?? null) || filled($row['role'] ?? null)
                || filled($row['existing_photo'] ?? null) || $request->hasFile("cast.$key.photo")))
            ->all();
        $request->merge(['cast' => $castRows]);

        $embed = trim((string) $request->input('embed_url', ''));
        if ($embed !== '') {
            $request->merge(['embed_url' => EmbedUrl::normalize($embed) ?? $embed]);
        }

        $trailerEmbed = trim((string) $request->input('trailer_embed_url', ''));
        if ($trailerEmbed !== '') {
            $request->merge(['trailer_embed_url' => EmbedUrl::normalize($trailerEmbed) ?? $trailerEmbed]);
        }

        foreach (['download_480p', 'download_720p', 'download_1080p'] as $field) {
            $dlLink = trim((string) $request->input($field, ''));
            if ($dlLink !== '') {
                $request->merge([$field => str_replace('/e/', '/v/', $dlLink)]);
            }
        }

        $validated = $request->validate($this->rules());

        if ($hasEpisodes) {
            $numbers = collect($validated['episodes'] ?? [])->pluck('number');
            if ($numbers->isEmpty()) {
                throw ValidationException::withMessages(['episodes' => 'Add at least one episode link, or untick "This title has episodes".']);
            }
            if ($numbers->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages(['episodes' => 'Each episode number can be used only once.']);
            }
        }

        return $validated;
    }

    private function movieData(array $validated, ?Movie $movie = null): array
    {
        $data = Arr::only($validated, [
            'title', 'description', 'stream_url', 'embed_url', 'trailer_embed_url', 'genre', 'year', 'language',
            'download_480p', 'download_720p', 'download_1080p', 'telegram_url', 'subtitle_url',
        ]);

        $newTgUrl = trim((string) ($validated['telegram_url'] ?? ''));
        if ($newTgUrl === '') {
            $data['telegram_added_at'] = null;
        } elseif (! $movie || $movie->telegram_url !== $newTgUrl || ! $movie->telegram_added_at) {
            $data['telegram_added_at'] = now();
        }

        $data['is_completed'] = ! empty($validated['episodes']) && ! empty($validated['is_completed']);
        $data['watch_with_sub'] = ! empty($validated['watch_with_sub']);
        $data['is_ad_free'] = ! empty($validated['is_ad_free']);
        $data['is_hidden'] = ! empty($validated['is_hidden']);
        $data['tags'] = Movie::normalizeTags($validated['tags'] ?? null);
        $data['type'] = $validated['type'] ?? $movie?->type ?? 'movie';

        if (! empty($validated['episodes'])) {
            $data['stream_url'] = null;
        }

        return $data;
    }

    private function syncEpisodes(Movie $movie, array $episodes): void
    {
        $movie->episodes()->delete();

        if ($episodes === []) {
            return;
        }

        $now = now();
        Episode::insert(
            collect($episodes)
                ->map(fn ($row) => [
                    'movie_id' => $movie->id,
                    'number' => (int) $row['number'],
                    'url' => $row['url'],
                    'subtitle_url' => filled($row['subtitle_url'] ?? null) ? $row['subtitle_url'] : null,
                    'download_url' => filled($row['download_url'] ?? null) ? $row['download_url'] : null,
                    'telegram_url' => filled($row['telegram_url'] ?? null) ? $row['telegram_url'] : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->sortBy('number')
                ->values()
                ->all()
        );
    }

    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'trailer' => ['nullable', 'mimes:mp4,mkv,webm,mov', 'max:30720'],
            'trailer_embed_url' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail) {
                $normalized = EmbedUrl::normalize($value);
                if ($normalized === null || ! str_contains($normalized, 'youtube')) {
                    $fail('Trailer link must be a valid YouTube link.');
                }
            }],
            'stream_url' => ['nullable', 'url:http,https', 'max:500'],
            'embed_url' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail) {
                if (EmbedUrl::normalize($value) === null) {
                    $fail('Watch now must be a YouTube, Vimeo, Bunny Stream or Cloudflare Stream player link (https).');
                }
            }],
            'subtitle_file' => ['nullable', 'file', 'max:2048', function (string $attribute, mixed $value, \Closure $fail) {
                $ext = strtolower((string) $value->getClientOriginalExtension());
                if (! in_array($ext, ['srt', 'vtt'], true)) {
                    $fail('Subtitle file must be a .srt or .vtt file.');
                }
            }],
            'type' => ['nullable', Rule::in(array_keys(config('auracinema.types')))],
            'genre' => ['nullable', Rule::in(config('auracinema.genres'))],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'language' => ['nullable', Rule::in(config('auracinema.languages'))],
            'tags' => ['nullable', 'string', 'max:300'],
            'is_completed' => ['nullable', 'boolean'],
            'watch_with_sub' => ['nullable', 'boolean'],
            'is_ad_free' => ['nullable', 'boolean'],
            'is_hidden' => ['nullable', 'boolean'],
            'episodes' => ['nullable', 'array', 'max:500'],
            'episodes.*.number' => ['required', 'integer', 'between:1,9999'],
            'episodes.*.url' => ['required', 'url:http,https', 'max:500'],
            'episodes.*.subtitle_url' => ['nullable', 'url:http,https', 'max:500'],
            'episodes.*.download_url' => ['nullable', 'url:http,https', 'max:500'],
            'episodes.*.telegram_url' => ['nullable', 'url:http,https', 'max:500'],
            'download_480p' => ['nullable', 'url:http,https', 'max:500'],
            'download_720p' => ['nullable', 'url:http,https', 'max:500'],
            'download_1080p' => ['nullable', 'url:http,https', 'max:500'],
            'telegram_url' => ['nullable', 'url:http,https', 'max:500'],
            'subtitle_url' => ['nullable', 'url:http,https', 'max:500'],
            'gallery_new' => ['nullable', 'array', 'max:'.self::MAX_GALLERY],
            'gallery_new.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'gallery_remove' => ['nullable', 'array'],
            'gallery_remove.*' => ['string', 'max:255'],
            'cast' => ['nullable', 'array', 'max:24'],
            'cast.*.name' => ['required', 'string', 'max:80'],
            'cast.*.role' => ['nullable', 'string', 'max:80'],
            'cast.*.photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'cast.*.existing_photo' => ['nullable', 'string', 'max:255'],
        ];
    }
}
