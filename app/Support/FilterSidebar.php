<?php

namespace App\Support;

use App\Models\Movie;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Numbers for the right-hand Genres / Release year / Languages box. Cached for 10 minutes. */
class FilterSidebar
{
    public const CACHE_KEY = 'filter_sidebar.v1';

    public static function data(): array
    {
        if (! Schema::hasTable('movies')) {
            return ['genres' => [], 'years' => [], 'languages' => []];
        }

        return Cache::remember(self::CACHE_KEY, 600, fn () => self::build());
    }

    private static function build(): array
    {
        $visible = fn () => Movie::query()->where('is_hidden', false);

        // Genres: exactly what the genre filter matches (an exact genre value).
        $genres = $visible()
            ->whereNotNull('genre')->where('genre', '!=', '')
            ->select('genre', DB::raw('count(*) as total'))
            ->groupBy('genre')->orderBy('genre')
            ->pluck('total', 'genre')->map(fn ($n) => (int) $n)->all();

        $years = $visible()
            ->whereNotNull('year')->where('year', '>=', 1900)->where('year', '<=', 2100)
            ->select('year', DB::raw('count(*) as total'))
            ->groupBy('year')->orderByDesc('year')
            ->pluck('total', 'year')->map(fn ($n) => (int) $n)->all();

        // Languages: the same rule the language filter uses (language column or a language tag).
        $op = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $languages = [];
        foreach (config('auracinema.languages', []) as $lang) {
            $tag = '%,'.addcslashes(Movie::normalizeTag($lang), '%_\\').',%';
            $total = $visible()
                ->where(fn ($w) => $w->where('language', $op, $lang)->orWhere('tags', $op, $tag))
                ->count();
            if ($total > 0) {
                $languages[$lang] = $total;
            }
        }

        return compact('genres', 'years', 'languages');
    }
}
