<?php

namespace App\Services;

use App\Models\User;
use App\Support\MediaStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * The one place that changes a user's own profile, so the website and the mobile app behave the same.
 */
class ProfileManager
{
    public function __construct(private readonly MediaOptimizer $media)
    {
    }

    /** Rules for the picture: small, a real image, no SVG. */
    public static function avatarRules(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
    }

    public static function detailRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'bio'  => ['nullable', 'string', 'max:160'],
        ];
    }

    public function updateDetails(User $user, string $name, ?string $bio): User
    {
        $user->name = trim($name);
        $bio = $bio === null ? null : trim($bio);
        $user->bio = ($bio === null || $bio === '') ? null : $bio;
        $user->save();

        return $user;
    }

    /** Crop + resize the picture, save it, then remove the previous one. */
    public function setAvatar(User $user, UploadedFile $file): User
    {
        $old = $user->avatar;

        // A new random name every time: files are cached for a year, so a re-used name would show the old picture.
        $user->avatar = $this->media->storeAvatar($file, 'u'.$user->id.'-'.Str::lower(Str::random(8)));
        $user->save();

        if ($old && $old !== $user->avatar) {
            MediaStore::forget($old);
        }

        return $user;
    }

    public function removeAvatar(User $user): User
    {
        $old = $user->avatar;

        $user->avatar = null;
        $user->save();

        MediaStore::forget($old);

        return $user;
    }
}
