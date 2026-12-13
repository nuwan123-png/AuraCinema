@extends('layouts.app')

@section('title', 'Free & Premium plans')
@section('description', 'Compare the Free and Premium plans on AuraCinema: free accounts get a few downloads, Premium is unlimited.')

@section('content')
    @php
        $free = $plans['free'];
        $premium = $plans['premium'];
        $freeLimitText = $free['download_limit'].' movie'.($free['download_limit'] === 1 ? '' : 's').($free['download_period'] === 'lifetime' ? '' : ' every month');
        $yearlySaving = max(0, ($premium['price_monthly_lkr'] * 12) - $premium['price_yearly_lkr']);
    @endphp

    <div class="mx-auto max-w-4xl">
        <h1 class="mb-1 text-center text-2xl font-extrabold">Choose your plan</h1>
        <p class="mb-8 text-center text-sm text-slate-400">Watching is always free. Downloads are where the plans differ.</p>

        @if(request('payment') === 'success')
            <div class="mb-6 flex items-center justify-center gap-2 rounded-xl border border-emerald-500/35 bg-emerald-500/10 p-4 text-center text-sm text-emerald-300" role="status">
                <i class="fa-solid fa-circle-check text-base"></i>
                <span>ගෙවීම සාර්ථකයි! තත්පර කිහිපයකින් ඔයාගේ <b>Premium</b> account එක auto-activate වේවි (පිටුව refresh කර බලන්න).</span>
            </div>
        @elseif(request('payment') === 'cancelled')
            <div class="mb-6 flex items-center justify-center gap-2 rounded-xl border border-amber-500/35 bg-amber-500/10 p-4 text-center text-sm text-amber-300" role="status">
                <i class="fa-solid fa-circle-info text-base"></i>
                <span>ගෙවීම අවලංගු කරන ලදී. ඔයාට ඕනෑම වෙලාවක නැවත උත්සාහ කරන්න පුළුවන්.</span>
            </div>
        @endif

        @if($user && $summary)
            <div class="mb-6 rounded-xl border border-white/10 bg-white/5 p-4 text-center text-sm">
                @if($summary['unlimited'])
                    <i class="fa-solid fa-crown mr-1 text-amber-300"></i> You are on <b>Premium</b>@if($user->premium_until) until <b>{{ $user->premium_until->format('d M Y') }}</b>@endif.
                    Renew any time to add more days.
                @else
                    You are on the <b>Free</b> plan: <b>{{ $summary['remaining'] }}</b> of {{ $summary['limit'] }} downloads left{{ $summary['period'] === 'month' ? ' this month' : '' }}.
                @endif
            </div>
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
                <span class="absolute right-4 top-4 rounded-full bg-amber-400 px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-black">Best value</span>
                <h2 class="text-lg font-extrabold"><i class="fa-solid fa-crown mr-1 text-amber-300"></i> {{ $premium['name'] }}</h2>
                <p class="mt-1 text-3xl font-extrabold">Rs. {{ number_format($premium['price_monthly_lkr']) }}<span class="text-sm font-semibold text-slate-400"> / month</span></p>
                <p class="text-xs text-slate-400">or Rs. {{ number_format($premium['price_yearly_lkr']) }} / year @if($yearlySaving > 0) &middot; save Rs. {{ number_format($yearlySaving) }}@endif</p>
                <ul class="mt-5 space-y-2 text-sm text-slate-200">
                    <li><i class="fa-solid fa-check mr-2 text-emerald-400"></i> Everything in Free</li>
                    <li><i class="fa-solid fa-check mr-2 text-emerald-400"></i> <b>Unlimited downloads</b> (all qualities, all episodes)</li>
                    <li><i class="fa-solid fa-check mr-2 text-emerald-400"></i> Instant auto-activation after payment</li>
                </ul>

                {{-- Instant Online Payment (PayHere) --}}
                <div class="mt-6 grid gap-2.5">
                    @auth
                        <form method="POST" action="{{ route('plans.checkout', 'monthly') }}">
                            @csrf
                            <button type="submit" class="btn-aura w-full cursor-pointer text-center">
                                <i class="fa-solid fa-bolt mr-1"></i> Pay Monthly &middot; Rs. {{ number_format($premium['price_monthly_lkr']) }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('plans.checkout', 'annual') }}">
                            @csrf
                            <button type="submit" class="btn-ghost w-full cursor-pointer border-amber-400/40 text-center hover:border-amber-400">
                                <i class="fa-solid fa-crown mr-1 text-amber-300"></i> Pay Annual &middot; Rs. {{ number_format($premium['price_yearly_lkr']) }}
                            </button>
                        </form>
                    @else
                        <a href="{{ route('user.auth') }}" class="btn-aura block w-full text-center">
                            <i class="fa-solid fa-right-to-bracket mr-1"></i> Sign in to Buy Monthly (Rs. {{ number_format($premium['price_monthly_lkr']) }})
                        </a>
                        <a href="{{ route('user.auth') }}" class="btn-ghost block w-full text-center">
                            <i class="fa-solid fa-crown mr-1 text-amber-300"></i> Sign in to Buy Annual (Rs. {{ number_format($premium['price_yearly_lkr']) }})
                        </a>
                    @endauth
                </div>

                {{-- Secondary WhatsApp Support Option --}}
                <div class="mt-4 border-t border-white/10 pt-3 text-center">
                    <p class="mb-2 text-[11px] text-slate-400">Or upgrade via bank transfer / WhatsApp support:</p>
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