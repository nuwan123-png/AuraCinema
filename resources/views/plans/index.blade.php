@extends('layouts.app')

@section('title', 'Free & Premium plans')
@section('description', 'Compare the Free and Premium plans on AuraCinema: free accounts get a few downloads, Premium is unlimited.')

@section('content')
    @php
        $free = $plans['free'];
        $premium = $plans['premium'];
        $freeLimitText = $free['download_limit'].' movie'.($free['download_limit'] === 1 ? '' : 's').($free['download_period'] === 'lifetime' ? '' : ' every month');
        $yearlySaving = max(0, ($premium['price_monthly_cents'] * 12) - $premium['price_yearly_cents']);

        $planExpiryCarbon = ($user && ($user->premium_until ?? $user->premium_expires_at))
            ? \Illuminate\Support\Carbon::parse($user->premium_until ?? $user->premium_expires_at)
            : null;
        $isUserPremium = $user && (($summary['unlimited'] ?? false) || ($planExpiryCarbon && $planExpiryCarbon->isFuture()));

        $latestPaidPlan = ($isUserPremium && \Illuminate\Support\Facades\Schema::hasTable('payments'))
            ? \App\Models\Payment::with('plan')
                ->where('user_id', $user->id)
                ->where('status', 'paid')
                ->latest('paid_at')
                ->first()
            : null;

        $isYearlyPackage = false;
        if ($isUserPremium) {
            $slugOrName = strtolower(($latestPaidPlan?->plan?->slug ?? '') . ' ' . ($latestPaidPlan?->plan?->name ?? ''));
            $daysLeft = $planExpiryCarbon ? (int) now()->diffInDays($planExpiryCarbon, false) : 0;
            $isYearlyPackage = str_contains($slugOrName, 'year')
                || str_contains($slugOrName, 'annual')
                || (($latestPaidPlan?->plan?->duration_days ?? 0) >= 300)
                || ($latestPaidPlan === null && $daysLeft > 60);
        }

        $activePackageLabel = $latestPaidPlan?->plan?->name
            ?? ($isYearlyPackage ? 'Premium Yearly (Annual)' : 'Premium Monthly');
    @endphp

    <div class="mx-auto max-w-4xl">
        <h1 class="mb-1 text-center text-2xl font-extrabold">Choose your plan</h1>
        <p class="mb-8 text-center text-sm text-slate-400">Watching is always free. Downloads are where the plans differ.</p>

        @if(request('payment') === 'submitted')
            <div class="mb-6 flex items-center justify-center gap-2 rounded-xl border border-emerald-500/35 bg-emerald-500/10 p-4 text-center text-sm text-emerald-300" role="status">
                <i class="fa-solid fa-circle-check text-base"></i>
                <span>ඔයාගේ payment receipt එක සාර්ථකව යොමු කළා! Admin පරීක්ෂා කළ වහාම ඔයාගේ <b>Premium</b> account එක activate වේවි.</span>
            </div>
        @endif

        @if($user && $summary)
            @if($isUserPremium)
                <div class="mb-6 rounded-2xl border border-amber-400/50 bg-gradient-to-r from-amber-500/15 via-purple-600/15 to-amber-500/15 p-5 shadow-xl">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-400 text-xl text-slate-950 shadow-md">
                                <i class="fa-solid fa-crown"></i>
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-300">
                                        🎉 Congratulations! Active Package
                                    </span>
                                    <span class="rounded-full bg-emerald-500/20 px-2.5 py-0.5 text-[11px] font-extrabold text-emerald-300">
                                        {{ $isYearlyPackage ? 'Yearly Plan' : 'Monthly Plan' }}
                                    </span>
                                </div>
                                <h2 class="mt-0.5 text-lg font-extrabold text-white">
                                    {{ $activePackageLabel }}
                                </h2>
                                <p class="text-xs text-slate-300">
                                    @if($planExpiryCarbon)
                                        Valid until <b>{{ $planExpiryCarbon->format('d M Y, h:i A') }}</b>
                                        ({{ max(1, (int) now()->diffInDays($planExpiryCarbon, false)) }} days remaining) &bull;
                                    @endif
                                    Renew any time to add more days.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('user.profile') }}" class="rounded-full border border-amber-400/40 bg-amber-400/10 px-4 py-2 text-xs font-bold text-amber-300 hover:bg-amber-400/20">
                            My Profile &rarr;
                        </a>
                    </div>
                </div>
            @else
                <div class="mb-6 rounded-xl border border-white/10 bg-white/5 p-4 text-center text-sm">
                    You are on the <b>Free</b> plan: <b>{{ $summary['remaining'] }}</b> of {{ $summary['limit'] }} downloads left{{ $summary['period'] === 'month' ? ' this month' : '' }}.
                </div>
            @endif
        @endif

        <div class="grid gap-5 md:grid-cols-2">
            {{-- Free --}}
            <div class="rounded-2xl border border-white/10 bg-white/5 p-6">
                <h2 class="text-lg font-extrabold">{{ $free['name'] }}</h2>
                <p class="mt-1 text-3xl font-extrabold">Rs. 0</p>
                <ul class="mt-5 space-y-2 text-sm text-slate-200">
                    <li><i class="fa-solid fa-check mr-2 text-emerald-400"></i> Watch everything online</li>
                    <li><i class="fa-solid fa-check mr-2 text-emerald-400"></i> Watchlist &amp; watch history</li>
                    <li><i class="fa-solid fa-check mr-2 text-emerald-400"></i> Download {{ $freeLimitText }}</li>
                    <li class="text-slate-500"><i class="fa-solid fa-xmark mr-2"></i> Unlimited downloads</li>
                </ul>
                @guest
                    <a href="{{ route('user.auth', ['mode' => 'register']) }}" class="btn-ghost mt-6 block w-full text-center">Create free account</a>
                @else
                    <span class="mt-6 block w-full rounded-full border border-white/10 py-2.5 text-center text-sm text-slate-400">{{ $summary && ! $summary['unlimited'] ? 'Your current plan' : 'Free' }}</span>
                @endguest
            </div>

            {{-- Premium --}}
            <div class="relative rounded-2xl border border-amber-400/40 bg-gradient-to-b from-amber-400/10 to-white/5 p-6 shadow-lg shadow-amber-500/10">
                <span class="absolute right-4 top-4 rounded-full bg-amber-400 px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-black">
                    {{ $isUserPremium ? 'Active' : 'Best value' }}
                </span>
                <h2 class="text-lg font-extrabold"><i class="fa-solid fa-crown mr-1 text-amber-300"></i> {{ $premium['name'] }}</h2>
                <p class="mt-1 text-3xl font-extrabold">{{ \App\Support\Money::format($premium['price_monthly_cents']) }}<span class="text-sm font-semibold text-slate-400"> / month</span></p>
                <p class="text-xs text-slate-400">or {{ \App\Support\Money::format($premium['price_yearly_cents']) }} / year @if($yearlySaving > 0) &middot; save {{ \App\Support\Money::format($yearlySaving) }}@endif</p>
                <ul class="mt-5 space-y-2 text-sm text-slate-200">
                    <li><i class="fa-solid fa-check mr-2 text-emerald-400"></i> Everything in Free</li>
                    @foreach($premium['features'] ?? [] as $feature)
                        <li><i class="fa-solid fa-check mr-2 text-emerald-400"></i> {{ $feature }}</li>
                    @endforeach
                    <li><i class="fa-solid fa-check mr-2 text-emerald-400"></i> Instant activation after receipt approval</li>
                </ul>

                {{-- Bank Transfer / QR Checkout --}}
                <div class="mt-6 grid gap-2.5">
                    @auth
                        <form method="POST" action="{{ route('plans.checkout', 'monthly') }}">
                            @csrf
                            <button type="submit" class="btn-aura w-full cursor-pointer text-center">
                                <i class="fa-solid fa-bolt mr-1"></i>
                                @if($isUserPremium && ! $isYearlyPackage)
                                    Current: Monthly &middot; Renew {{ \App\Support\Money::format($premium['price_monthly_cents']) }}
                                @else
                                    Pay Monthly &middot; {{ \App\Support\Money::format($premium['price_monthly_cents']) }}
                                @endif
                            </button>
                        </form>

                        <form method="POST" action="{{ route('plans.checkout', 'annual') }}">
                            @csrf
                            <button type="submit" class="btn-ghost w-full cursor-pointer border-amber-400/40 text-center hover:border-amber-400">
                                <i class="fa-solid fa-crown mr-1 text-amber-300"></i>
                                @if($isUserPremium && $isYearlyPackage)
                                    Current: Yearly &middot; Renew {{ \App\Support\Money::format($premium['price_yearly_cents']) }}
                                @else
                                    Pay Annual (Yearly) &middot; {{ \App\Support\Money::format($premium['price_yearly_cents']) }}
                                @endif
                            </button>
                        </form>
                    @else
                        <a href="{{ route('user.auth') }}" class="btn-aura block w-full text-center">
                            <i class="fa-solid fa-right-to-bracket mr-1"></i> Sign in to Buy Monthly ({{ \App\Support\Money::format($premium['price_monthly_cents']) }})
                        </a>
                        <a href="{{ route('user.auth') }}" class="btn-ghost block w-full text-center">
                            <i class="fa-solid fa-crown mr-1 text-amber-300"></i> Sign in to Buy Annual ({{ \App\Support\Money::format($premium['price_yearly_cents']) }})
                        </a>
                    @endauth
                </div>

                {{-- Secondary WhatsApp Support Option --}}
                <div class="mt-4 border-t border-white/10 pt-3 text-center">
                    <p class="mb-2 text-[11px] text-slate-400">Need help with payment? Contact WhatsApp support:</p>
                    <div class="flex items-center justify-center gap-3 text-xs">
                        <a href="{{ $whatsappMonthly }}" target="_blank" rel="noopener" class="font-semibold text-emerald-400 transition hover:underline">
                            <i class="fa-brands fa-whatsapp mr-1"></i> Monthly
                        </a>
                        <span class="text-slate-600">&bull;</span>
                        <a href="{{ $whatsappYearly }}" target="_blank" rel="noopener" class="font-semibold text-emerald-400 transition hover:underline">
                            <i class="fa-brands fa-whatsapp mr-1"></i> Yearly
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection