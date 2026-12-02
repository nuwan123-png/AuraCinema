<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ProfileManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class WebProfileController extends Controller
{
    public function __construct(private readonly ProfileManager $profiles)
    {
    }

    public function edit()
    {
        return view('auth.edit-profile', ['user' => Auth::user()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(ProfileManager::detailRules() + [
            'avatar'        => ['nullable', ...ProfileManager::avatarRules()],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();

        // Picture first: if it cannot be read, nothing else is saved and the form shows the error.
        if ($request->hasFile('avatar')) {
            $this->profiles->setAvatar($user, $request->file('avatar'));
        } elseif ($request->boolean('remove_avatar')) {
            $this->profiles->removeAvatar($user);
        }

        $this->profiles->updateDetails($user, $data['name'], $data['bio'] ?? null);

        return redirect()->route('user.profile')->with('success', 'Profile updated.');
    }

    public function password(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        $request->user()->forceFill(['password' => Hash::make($data['password'])])->save();

        return redirect()->route('user.profile.edit')->with('success', 'Password changed.');
    }
}
