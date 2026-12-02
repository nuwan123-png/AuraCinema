<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * The "how to add an ad blocker" tutorial video.
 *
 * To publish it, upload the video to the media bucket (R2) as  tutorials/adblock-tutorial.mp4
 * (optional cover picture: tutorials/adblock-tutorial.jpg). No code change and no redeploy: the website
 * and the mobile app pick it up within a few minutes. Delete the file and the buttons disappear again.
 *
 * Set ADBLOCK_TUTORIAL_URL to use a video from somewhere else instead.
 */
class AdblockTutorial
{
    public const VIDEO = 'tutorials/adblock-tutorial.mp4';

    public const POSTER = 'tutorials/adblock-tutorial.jpg';

    private const CACHE_SECONDS = 300;

    /** @return array{url: string, poster: ?string}|null null = no tutorial is available */
    public static function get(): ?array
    {
        $override = trim((string) config('auracinema.adblock_tutorial_url'));

        if ($override !== '') {
            return ['url' => $override, 'poster' => null];
        }

        // "false" is cached too, so a missing file does not cost a bucket lookup on every page view.
        $found = Cache::remember(
            'adblock_tutorial.'.(MediaStore::remoteName() ?? 'public'),
            self::CACHE_SECONDS,
            fn () => self::lookup() ?? false,
        );

        return $found ?: null;
    }

    private static function lookup(): ?array
    {
        try {
            $disk = Storage::disk(MediaStore::remoteName() ?? 'public');

            if (! $disk->exists(self::VIDEO)) {
                return null;
            }

            return [
                'url' => (string) MediaStore::url(self::VIDEO),
                'poster' => $disk->exists(self::POSTER) ? MediaStore::url(self::POSTER) : null,
            ];
        } catch (Throwable) {
            return null; // the bucket is unreachable: show no tutorial rather than break the page
        }
    }
}
