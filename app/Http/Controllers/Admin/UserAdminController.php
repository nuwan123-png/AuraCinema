<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/** Admin page: find an account, give / remove Premium, unlock a locked sign-in. */
class UserAdminController extends Controller
{
    public function index(Request $request)
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $op = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $users = User::query()
            ->when($q !== '', function ($query) use ($q, $op) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('email', $op, $like)->orWhere('name', $op, $like));
            })
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return view('admin.users', [
            'users' => $users,
            'q' => $q,
            'premiumCount' => User::where('premium_until', '>', now())->count(),
            'lockedCount' => User::where('locked_until', '>', now())->count(),
        ]);
    }

    /** Add days of Premium. Extends from today, or from the current end date when still active. */
    public function grant(Request $request, User $user)
    {
        $data = $request->validate(['days' => ['required', 'integer', 'min:1', 'max:3650']]);

        $start = $user->isPremium() ? $user->premium_until : now();
        $user->forceFill(['premium_until' => $start->copy()->addDays((int) $data['days'])])->save();

        return back()->with('success', $user->email.' is Premium until '.$user->premium_until->format('d M Y').'.');
    }

    public function revoke(User $user)
    {
        $user->forceFill(['premium_until' => null])->save();

        return back()->with('success', $user->email.' is back on the Free plan.');
    }

    public function unlock(User $user)
    {
        $user->forceFill(['locked_until' => null, 'failed_login_attempts' => 0])->save();

        return back()->with('success', 'Sign-in unlocked for '.$user->email.'.');
    }
}
