{{-- Who may download: guests sign in, Free accounts have a small quota, Premium is unlimited. --}}
@php
    $dlUser = auth()->user();
    $dlSummary = $dlUser ? app(\App\Services\DownloadQuota::class)->summary($dlUser) : null;
    $dlFree = config('auracinema.plans.free');
@endphp

@guest
    <div class="mb-4 rounded-xl border border-sky-400/30 bg-sky-500/10 p-3 text-xs leading-relaxed text-sky-100">
        <i class="fa-solid fa-lock mr-1"></i>
        Sign in (free) to download. Free accounts can download <b>{{ $dlFree['download_limit'] }}</b>
        {{ $dlFree['download_period'] === 'lifetime' ? 'movies' : 'movies every month' }};
        <a href="{{ route('plans') }}" class="font-bold text-orange-300 underline">Premium</a> is unlimited.
        <a href="{{ route('user.auth') }}" class="ml-1 font-bold text-white underline">Sign in</a>
    </div>
@else
    @if($dlSummary['unlimited'])
        <div class="mb-4 rounded-xl border border-emerald-400/30 bg-emerald-500/10 p-3 text-xs text-emerald-100">
            <i class="fa-solid fa-crown mr-1 text-amber-300"></i> Premium: unlimited downloads
            @if($dlUser->premium_until) &middot; until {{ $dlUser->premium_until->format('d M Y') }} @endif
        </div>
    @else
        <div class="mb-4 rounded-xl border border-white/10 bg-white/5 p-3 text-xs text-slate-200">
            <i class="fa-solid fa-download mr-1 text-orange-400"></i>
            Free plan: <b>{{ $dlSummary['remaining'] }}</b> of {{ $dlSummary['limit'] }} downloads left
            {{ $dlSummary['period'] === 'month' ? 'this month' : '' }}.
            <a href="{{ route('plans') }}" class="ml-1 font-bold text-orange-300 underline">Go Premium</a>
        </div>
    @endif
@endguest
