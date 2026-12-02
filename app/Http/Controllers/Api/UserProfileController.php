<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ProfileManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;

/** Mobile app "Edit profile". Same rules as the website, through ProfileManager. */
class UserProfileController extends Controller
{
    public function __construct(private readonly ProfileManager $profiles)
    {
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()->toProfileArray()]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(ProfileManager::detailRules());

        $user = $this->profiles->updateDetails($request->user(), $data['name'], $data['bio'] ?? null);

        return response()->json(['user' => $user->toProfileArray(), 'message' => 'Profile updated']);
    }

    public function avatar(Request $request): JsonResponse
    {
        $request->validate(['avatar' => ['required', ...ProfileManager::avatarRules()]]);

        $user = $this->profiles->setAvatar($request->user(), $request->file('avatar'));

        return response()->json(['user' => $user->toProfileArray(), 'message' => 'Picture updated']);
    }

    public function destroyAvatar(Request $request): JsonResponse
    {
        $user = $this->profiles->removeAvatar($request->user());

        return response()->json(['user' => $user->toProfileArray(), 'message' => 'Picture removed']);
    }

    public function password(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => Hash::make($data['password'])])->save();

        // Sign out every other phone / browser that used the old password; keep this one.
        $current = $user->currentAccessToken();
        $keep = $current instanceof PersonalAccessToken ? $current->id : null;
        $user->tokens()->when($keep, fn ($q, $id) => $q->where('id', '!=', $id))->delete();

        return response()->json(['message' => 'Password changed']);
    }
}
