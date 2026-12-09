@extends('layouts.app')

@section('title', 'Users')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <h1 class="text-lg font-bold">Users
            <span class="text-sm font-normal text-slate-400">&middot; {{ $premiumCount }} Premium &middot; {{ $lockedCount }} locked</span>
        </h1>
        <form method="GET" action="{{ route('admin.users') }}" class="flex gap-2">
            <input type="search" name="q" value="{{ $q }}" placeholder="Search e-mail or name"
                   class="w-56 rounded-md border border-white/10 bg-zinc-900 px-3 py-2 text-sm text-white focus:border-orange-500 focus:outline-none">
            <button class="rounded-md bg-white/10 px-3 py-2 text-sm font-semibold hover:bg-white/20">Search</button>
        </form>
    </div>

    @if(session('success'))
        <div class="mb-3 rounded-md border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    @forelse($users as $u)
        <div class="mb-2 rounded-md border border-white/10 bg-zinc-900/60 p-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate font-semibold text-white">{{ $u->name }} <span class="font-normal text-slate-400">&lt;{{ $u->email }}&gt;</span></p>
                    <p class="mt-1 text-xs text-slate-400">
                        Joined {{ $u->created_at?->format('d M Y') }} &middot;
                        @if($u->isPremium())
                            <span class="font-bold text-amber-300"><i class="fa-solid fa-crown"></i> Premium until {{ $u->premium_until->format('d M Y') }}</span>
                        @else
                            Free
                        @endif
                        @if($u->isLocked())
                            &middot; <span class="font-bold text-rose-400"><i class="fa-solid fa-lock"></i> Sign-in locked until {{ $u->locked_until->format('H:i') }}</span>
                        @elseif($u->failed_login_attempts > 0)
                            &middot; {{ $u->failed_login_attempts }} wrong password(s)
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.users.grant', $u) }}" class="flex items-center gap-1">
                        @csrf
                        <select name="days" class="rounded-md border border-white/10 bg-zinc-900 px-2 py-1.5 text-xs text-white">
                            <option value="30">+30 days</option>
                            <option value="90">+90 days</option>
                            <option value="365">+365 days</option>
                            <option value="3650">+10 years</option>
                        </select>
                        <button class="rounded-md bg-amber-400 px-3 py-1.5 text-xs font-bold text-black hover:bg-amber-300">Give Premium</button>
                    </form>

                    @if($u->isPremium())
                        <form method="POST" action="{{ route('admin.users.revoke', $u) }}" data-confirm="Remove Premium from {{ $u->email }}?">
                            @csrf @method('DELETE')
                            <button class="rounded-md bg-white/10 px-3 py-1.5 text-xs font-semibold hover:bg-white/20">Remove</button>
                        </form>
                    @endif

                    @if($u->isLocked() || $u->failed_login_attempts > 0)
                        <form method="POST" action="{{ route('admin.users.unlock', $u) }}">
                            @csrf
                            <button class="rounded-md bg-rose-500/20 px-3 py-1.5 text-xs font-semibold text-rose-300 hover:bg-rose-500 hover:text-white">Unlock sign-in</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <p class="py-16 text-center text-sm text-slate-400">No users found.</p>
    @endforelse
@endsection
