<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WatchHistory;
use App\Services\LoginGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class WebUserAuthController extends Controller
{
    public function showAuthForm(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('user.profile');
        }
        return view('auth.user-auth', [
            'initialTab' => $request->query('mode', 'login'),
        ]);
    }

    public function profile()
    {
        $history = WatchHistory::where('user_id', Auth::id())
            ->orderByDesc('updated_at')
            ->limit(30)
            ->get();

        $watchlist = \Illuminate\Support\Facades\Schema::hasTable('watchlists')
            ? \App\Models\Watchlist::where('user_id', Auth::id())->latest('id')->limit(200)->get()
            : collect();

        return view('auth.user-profile', [
            'user' => Auth::user(),
            'history' => $history,
            'watchlist' => $watchlist,
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect('/');
    }

    public function login(Request $request, LoginGuard $guard)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        // Too many wrong passwords: sign-in is disabled, even for the right password.
        if (($seconds = $guard->lockedSeconds($credentials['email'])) > 0) {
            return back()->withErrors(['email' => $guard->lockedMessage($seconds)])->onlyInput('email');
        }

        if (Auth::attempt($credentials, true)) {
            $guard->clear($credentials['email']);
            $request->session()->regenerate();
            return redirect()->intended('/');
        }

        $triesLeft = $guard->fail($credentials['email']);

        return back()
            ->withErrors(['email' => $guard->wrongMessage($triesLeft)])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}