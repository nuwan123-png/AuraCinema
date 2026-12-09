<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        $token = $user->createToken('auracinema-mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
            ],
        ], 201);
    }

    public function login(Request $request, LoginGuard $guard)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $email = (string) $request->email;

        if (($seconds = $guard->lockedSeconds($email)) > 0) {
            return response()->json([
                'message' => $guard->lockedMessage($seconds),
                'code' => 'login_locked',
                'retry_after' => $seconds,
            ], 429, ['Retry-After' => $seconds]);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            $triesLeft = $guard->fail($email);

            if ($triesLeft <= 0) {
                $seconds = $guard->lockedSeconds($email) ?: $guard->lockMinutes() * 60;

                return response()->json([
                    'message' => $guard->lockedMessage($seconds),
                    'code' => 'login_locked',
                    'retry_after' => $seconds,
                ], 429, ['Retry-After' => $seconds]);
            }

            throw ValidationException::withMessages([
                'email' => [$guard->wrongMessage($triesLeft)],
            ]);
        }

        $guard->clear($email);
        $token = $user->createToken('auracinema-mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }
}