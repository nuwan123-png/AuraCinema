<?php

namespace App\Support;

use App\Models\Episode;
use App\Models\Movie;
use Illuminate\Support\Str;

/**
 * The ONE place that knows every official download address of a title.
 * Pages and APIs only ever hand out a "key" (1080p, 720p, 480p, stream, embed, telegram, ep-12, ep-12-tg);
 * the real address is looked up here, after the download gate has said yes.
 */
class DownloadLinks
{
    private const HOSTS = '(?:www\.)?(?:streamtape\.[a-z]+|stape\.[a-z]+|strcloud\.[a-z]+)';

    /** Streamtape "/e/" (embed) pages become "/v/" (download) pages. */
    public static function toDownloadUrl(?string $raw): ?string
    {
        $url = trim((string) $raw);
        if ($url === '') {
            return null;
        }

        return preg_replace('~(https?://'.self::HOSTS.')/e/~i', '$1/v/', $url) ?? $url;
    }

    public static function isDirect(?string $url): bool
    {
        $path = strtolower((string) parse_url((string) $url, PHP_URL_PATH));

        return str_ends_with($path, '.mp4')
            || str_ends_with($path, '.mkv')
            || str_ends_with($path, '.webm')
            || str_ends_with($path, '.mov')
            || str_contains(strtolower((string) $url), '.r2.dev/');
    }

    /**
     * The quality buttons of a title, best first.
     *
     * @return list<array{key:string,label:string,badge:string,url:string,direct:bool,filename:string}>
     */
    public static function options(Movie $movie): array
    {
        $base = Str::slug($movie->title) ?: 'auracinema-movie';
        $out = [];
        $add = function (string $key, string $label, string $badge, ?string $raw, string $filename) use (&$out): void {
            $url = self::toDownloadUrl($raw);
            if ($url === null) {
                return;
            }
            $out[] = ['key' => $key, 'label' => $label, 'badge' => $badge, 'url' => $url, 'direct' => self::isDirect($url), 'filename' => $filename];
        };

        $add('1080p', '1080p FHD', 'FHD', $movie->download_1080p, $base.'-1080p.mp4');
        $add('720p', '720p HD', 'HD', $movie->download_720p, $base.'-720p.mp4');
        $add('480p', '480p SD', 'SD', $movie->download_480p, $base.'-480p.mp4');

        $stream = self::toDownloadUrl($movie->stream_url);
        if ($stream !== null && ! collect($out)->contains(fn ($o) => $o['url'] === $stream)) {
            $add('stream', 'Direct MP4', 'MP4', $movie->stream_url, $base.'.mp4');
        }
        if ($out === []) {
            $add('embed', 'Download Movie', 'HD', $movie->embed_url, $base.'.mp4');
        }

        return $out;
    }

    /** The download address of one episode (its own download link, else its stream link). */
    public static function episodeUrl(Episode $episode): ?string
    {
        return self::toDownloadUrl(filled($episode->download_url) ? $episode->download_url : $episode->url);
    }

    /**
     * Turns a key into the real address.
     *
     * @return array{url:string,episode_id:?int,kind:string}|null  null = no such download
     */
    public static function resolve(Movie $movie, string $key): ?array
    {
        $key = trim($key);

        if ($key === 'telegram') {
            return filled($movie->telegram_url) ? ['url' => trim($movie->telegram_url), 'episode_id' => null, 'kind' => 'telegram'] : null;
        }

        if (preg_match('/^ep-(\d+)(-tg)?$/', $key, $m)) {
            $episode = $movie->episodes()->whereKey((int) $m[1])->first();
            if (! $episode) {
                return null;
            }
            if (($m[2] ?? '') === '-tg') {
                return filled($episode->telegram_url) ? ['url' => trim($episode->telegram_url), 'episode_id' => $episode->id, 'kind' => 'ep-telegram'] : null;
            }
            $url = self::episodeUrl($episode);

            return $url ? ['url' => $url, 'episode_id' => $episode->id, 'kind' => 'episode'] : null;
        }

        foreach (self::options($movie) as $option) {
            if ($option['key'] === $key) {
                return ['url' => $option['url'], 'episode_id' => null, 'kind' => $key];
            }
        }

        return null;
    }
}
