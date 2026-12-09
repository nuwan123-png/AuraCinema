<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Support\MediaStore;

#[Fillable(['name', 'email', 'password', 'avatar', 'bio'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'premium_until' => 'datetime',
            'locked_until' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Public address of the profile picture, or null when the user has none. */
    public function avatarUrl(): ?string
    {
        return MediaStore::url($this->avatar);
    }

    /** True while a Premium plan is paid up (premium_until is in the future). */
    public function isPremium(): bool
    {
        return $this->premium_until !== null && $this->premium_until->isFuture();
    }

    /** "premium" or "free". */
    public function planKey(): string
    {
        return $this->isPremium() ? 'premium' : 'free';
    }

    /** True while sign-in is disabled after too many wrong passwords. */
    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /** The JSON the website and the mobile app use for "who am I". */
    public function toProfileArray(): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'email'         => $this->email,
            'bio'           => $this->bio,
            'avatar_url'    => $this->avatarUrl(),
            'plan'          => $this->planKey(),
            'is_premium'    => $this->isPremium(),
            'premium_until' => $this->isPremium() ? $this->premium_until->toIso8601String() : null,
            'downloads'     => app(\App\Services\DownloadQuota::class)->summary($this),
        ];
    }
}
