<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — AuraCinema</title>
    <style>
        :root {
            --bg: #0A0E17;
            --card: #131B2E;
            --blue: #2563EB;
            --cyan: #38BDF8;
            --gold: #FBBF24;
            --gold-dark: #D97706;
            --rose: #F43F5E;
            --red: #EF4444;
            --line: rgba(255, 255, 255, 0.09);
        }
        * { box-sizing: border-box; }
        body {
            background: var(--bg);
            color: #fff;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            padding: 20px 20px 48px;
        }
        .container { max-width: 1040px; margin: 0 auto; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .back-btn {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--cyan); text-decoration: none; font-weight: 700; font-size: 14px;
            padding: 8px 14px 8px 10px; border-radius: 999px;
            background: rgba(56, 189, 248, 0.08); border: 1px solid rgba(56, 189, 248, 0.18);
            transition: background .2s, transform .2s;
        }
        .back-btn:hover { background: rgba(56, 189, 248, 0.16); transform: translateX(-2px); }

        /* Banner + header */
        .banner {
            height: 190px; border-radius: 26px; position: relative; overflow: hidden;
            background:
                radial-gradient(420px 220px at 12% 20%, rgba(56, 189, 248, 0.55), transparent 70%),
                radial-gradient(460px 240px at 85% 30%, rgba(139, 92, 246, 0.50), transparent 70%),
                linear-gradient(120deg, rgba(37, 99, 235, 0.60), rgba(19, 27, 46, 0.9));
            border: 1px solid var(--line);
        }
        .banner.is-premium {
            background:
                radial-gradient(420px 220px at 14% 20%, rgba(251, 191, 36, 0.45), transparent 70%),
                radial-gradient(460px 240px at 85% 30%, rgba(139, 92, 246, 0.52), transparent 70%),
                linear-gradient(120deg, rgba(217, 119, 6, 0.42), rgba(19, 27, 46, 0.92));
            border-color: rgba(251, 191, 36, 0.32);
        }
        .banner::after {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(to bottom, transparent 55%, rgba(10, 14, 23, 0.55));
        }
        .head {
            display: grid; grid-template-columns: auto 1fr auto; gap: 22px; align-items: end;
            padding: 0 26px; margin-top: -58px; position: relative; z-index: 2;
        }
        .avatar-ring {
            width: 128px; height: 128px; border-radius: 34px; padding: 4px;
            background: linear-gradient(135deg, var(--blue), var(--cyan));
            box-shadow: 0 14px 40px rgba(37, 99, 235, 0.45);
        }
        .avatar-ring.is-premium {
            background: linear-gradient(135deg, #F59E0B, #FBBF24, #FDE047);
            box-shadow: 0 14px 40px rgba(251, 191, 36, 0.45);
        }
        .avatar {
            width: 100%; height: 100%; border-radius: 30px; background: var(--blue);
            border: 4px solid var(--bg);
            display: flex; align-items: center; justify-content: center;
            font-size: 50px; font-weight: 800; overflow: hidden;
        }
        .avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .who { padding-bottom: 6px; min-width: 0; }
        .name-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .name { font-size: 28px; font-weight: 800; letter-spacing: -0.3px; margin: 0; }
        .pro {
            display: inline-flex; align-items: center; gap: 5px;
            font-size: 10.5px; font-weight: 800; letter-spacing: .8px; padding: 4px 10px; border-radius: 8px;
            background: linear-gradient(135deg, var(--blue), var(--cyan)); color: #fff;
        }
        .pro.is-premium {
            background: linear-gradient(135deg, #F59E0B, #FBBF24);
            color: #0A0E17;
            box-shadow: 0 4px 14px rgba(251, 191, 36, 0.35);
        }
        .tagline { color: rgba(255, 255, 255, 0.62); font-size: 14px; margin: 4px 0 0; overflow-wrap: anywhere; }
        .email { color: rgba(255, 255, 255, 0.45); font-size: 13px; margin: 2px 0 0; overflow-wrap: anywhere; }

        /* Premium Congratulations Card */
        .congrats-card {
            margin-top: 14px;
            padding: 14px 16px;
            border-radius: 18px;
            background: linear-gradient(135deg, rgba(251, 191, 36, 0.16), rgba(139, 92, 246, 0.16));
            border: 1px solid rgba(251, 191, 36, 0.42);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.3);
        }
        .congrats-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .crown-badge {
            width: 44px; height: 44px; border-radius: 14px; flex: none;
            background: linear-gradient(135deg, #F59E0B, #FBBF24);
            color: #0A0E17;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 6px 18px rgba(251, 191, 36, 0.35);
        }
        .congrats-title {
            font-size: 14.5px; font-weight: 800; color: #FDE68A; margin: 0;
            display: flex; align-items: center; gap: 7px; flex-wrap: wrap;
        }
        .pkg-pill {
            font-size: 10.5px; font-weight: 800; padding: 2px 8px; border-radius: 999px;
            background: rgba(16, 185, 129, 0.22); color: #6EE7B7; border: 1px solid rgba(16, 185, 129, 0.4);
        }
        .congrats-sub { font-size: 12.5px; color: rgba(255, 255, 255, 0.8); margin: 3px 0 0; }
        .congrats-link {
            text-decoration: none; font-size: 12px; font-weight: 800;
            color: #FBBF24; background: rgba(251, 191, 36, 0.14);
            border: 1px solid rgba(251, 191, 36, 0.35);
            padding: 7px 14px; border-radius: 999px; white-space: nowrap;
            transition: background .2s;
        }
        .congrats-link:hover { background: rgba(251, 191, 36, 0.25); }

        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 16px; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px; border: 0; cursor: pointer; text-decoration: none;
            font: inherit; font-size: 13.5px; font-weight: 700; padding: 10px 18px; border-radius: 999px;
            transition: transform .18s, box-shadow .18s, background .18s;
        }
        .btn svg { width: 16px; height: 16px; flex: none; }
        .btn:hover { transform: translateY(-2px); }
        .btn-primary { background: linear-gradient(135deg, var(--blue), #3b82f6 55%, var(--cyan)); color: #fff; box-shadow: 0 8px 22px rgba(37, 99, 235, 0.4); }
        .btn-primary:hover { box-shadow: 0 12px 28px rgba(37, 99, 235, 0.55); }
        .btn-ghost { background: rgba(255, 255, 255, 0.05); color: #fff; border: 1px solid var(--line); }
        .btn-ghost:hover { background: rgba(255, 255, 255, 0.10); }
        .btn-danger { background: rgba(239, 68, 68, 0.10); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.35); }
        .btn-danger:hover { background: var(--red); color: #fff; }

        .stats { display: flex; gap: 10px; padding-bottom: 6px; }
        .stat {
            min-width: 92px; text-align: center; padding: 12px 14px; border-radius: 18px; cursor: pointer;
            background: var(--card); border: 1px solid var(--line); color: #fff; font: inherit;
            transition: transform .18s, background .18s, border-color .18s;
        }
        .stat:hover { transform: translateY(-3px); }
        .stat b { display: block; font-size: 24px; font-weight: 800; line-height: 1.1; }
        .stat span { display: block; margin-top: 3px; font-size: 11px; color: rgba(255, 255, 255, 0.55); font-weight: 600; }
        .plan-card {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            margin-top: 12px; padding: 12px 16px; border-radius: 16px; text-decoration: none; color: #fff;
            background: rgba(255, 255, 255, 0.05); border: 1px solid var(--line); font-size: 13px;
            grid-column: 1 / -1;
        }
        .plan-card b { font-size: 14px; }
        .plan-card small { display: block; margin-top: 2px; color: rgba(255, 255, 255, 0.6); font-size: 12px; }
        .plan-card em { font-style: normal; font-weight: 800; color: #fbbf24; font-size: 12px; white-space: nowrap; }
        .plan-card.is-premium { background: linear-gradient(90deg, rgba(251, 191, 36, 0.16), rgba(16, 185, 129, 0.12)); border-color: rgba(251, 191, 36, 0.35); }
        .stat.active { background: var(--blue); border-color: transparent; box-shadow: 0 10px 26px rgba(37, 99, 235, 0.45); }
        .stat.active span { color: rgba(255, 255, 255, 0.85); }
        .stat.static { cursor: default; }
        .stat.static:hover { transform: none; }

        /* Tabs */
        .tabs { display: flex; gap: 6px; margin: 34px 0 20px; border-bottom: 1px solid var(--line); }
        .tab {
            position: relative; background: none; border: 0; color: rgba(255, 255, 255, 0.55); cursor: pointer;
            font: inherit; font-size: 14.5px; font-weight: 700; padding: 12px 16px;
            display: inline-flex; align-items: center; gap: 8px; transition: color .2s;
        }
        .tab:hover { color: #fff; }
        .tab sup { font-size: 10.5px; font-weight: 800; color: var(--cyan); background: rgba(56, 189, 248, 0.14); padding: 2px 7px; border-radius: 999px; }
        .tab::after {
            content: ''; position: absolute; left: 12px; right: 12px; bottom: -1px; height: 3px; border-radius: 3px;
            background: linear-gradient(90deg, var(--blue), var(--cyan)); transform: scaleX(0); transition: transform .25s;
        }
        .tab.active { color: #fff; }
        .tab.active::after { transform: scaleX(1); }
        [hidden] { display: none !important; }

        .panel-title { display: flex; align-items: center; gap: 10px; font-size: 19px; font-weight: 800; margin: 0 0 16px; }
        .panel-title i { width: 4px; height: 20px; border-radius: 4px; background: var(--cyan); display: block; }
        .panel-title i.rose { background: var(--rose); }

        /* Grid + cards */
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(168px, 1fr)); gap: 18px; }
        .grid > .card, .card a, .meta { min-width: 0; }
        .card {
            position: relative; background: var(--card); border: 1px solid var(--line); border-radius: 22px; padding: 9px;
            transition: transform .22s, box-shadow .22s, border-color .22s;
        }
        .card:hover { transform: translateY(-5px); box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45); border-color: rgba(56, 189, 248, 0.35); }
        .card a { text-decoration: none; color: inherit; display: block; }
        .poster { position: relative; aspect-ratio: 2 / 3; border-radius: 15px; overflow: hidden; background: #0B0F1A; }
        .poster img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .4s; }
        .card:hover .poster img { transform: scale(1.05); }
        .play {
            position: absolute; left: 50%; top: 50%; width: 46px; height: 46px; margin: -23px 0 0 -23px; border-radius: 50%;
            background: rgba(37, 99, 235, 0.92); display: flex; align-items: center; justify-content: center;
            opacity: 0; transform: scale(.7); transition: opacity .22s, transform .22s; box-shadow: 0 8px 24px rgba(37, 99, 235, 0.6);
        }
        .play svg { width: 18px; height: 18px; margin-left: 2px; }
        .card:hover .play { opacity: 1; transform: scale(1); }
        .progress { position: absolute; left: 0; right: 0; bottom: 0; height: 5px; background: rgba(255, 255, 255, 0.22); }
        .progress i { display: block; height: 100%; background: linear-gradient(90deg, var(--blue), var(--cyan)); }
        .rm {
            position: absolute; top: 15px; right: 15px; z-index: 3; width: 30px; height: 30px; border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.18); background: rgba(10, 14, 23, 0.72); color: #fff; cursor: pointer;
            backdrop-filter: blur(8px); font-size: 12px; display: flex; align-items: center; justify-content: center;
            transition: background .18s, transform .18s;
        }
        .rm:hover { background: var(--red); transform: scale(1.1); }
        .meta { padding: 10px 4px 4px; }
        .title { font-size: 13.5px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sub { display: flex; align-items: center; justify-content: space-between; margin-top: 6px; font-size: 11px; color: rgba(255, 255, 255, 0.5); gap: 6px; }
        .chip { font-weight: 800; letter-spacing: .4px; color: var(--cyan); background: rgba(56, 189, 248, 0.13); padding: 3px 8px; border-radius: 8px; font-size: 10.5px; }
        .chip.rose { color: #fda4af; background: rgba(244, 63, 94, 0.14); }

        .empty {
            text-align: center; padding: 46px 20px; border: 1px dashed rgba(255, 255, 255, 0.16); border-radius: 22px;
            color: rgba(255, 255, 255, 0.62); background: rgba(19, 27, 46, 0.5);
        }
        .empty svg { width: 40px; height: 40px; opacity: .55; margin-bottom: 10px; }
        .empty p { margin: 0 0 14px; line-height: 1.6; }

        .toast {
            position: fixed; left: 50%; bottom: 24px; transform: translateX(-50%); z-index: 50;
            background: #16A34A; color: #fff; font-weight: 700; font-size: 14px; padding: 12px 20px; border-radius: 999px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.45); transition: opacity .4s, transform .4s;
        }

        @media (max-width: 820px) {
            .head { grid-template-columns: auto 1fr; gap: 16px; padding: 0 14px; margin-top: -48px; }
            .stats { grid-column: 1 / -1; }
            .stat { flex: 1; min-width: 0; }
            .avatar-ring { width: 96px; height: 96px; border-radius: 28px; }
            .avatar { border-radius: 24px; font-size: 38px; }
            .name { font-size: 22px; }
            .banner { height: 150px; border-radius: 22px; }
        }
        @media (max-width: 480px) {
            body { padding: 14px 14px 40px; }
            .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
            .head { grid-template-columns: 1fr; }
            .avatar-ring { margin-top: 0; }
        }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
    </style>
</head>
<body>
    @php
        $hours = $history->sum('position_seconds') / 3600;
        $hoursLabel = $hours >= 10 ? number_format($hours, 0) : number_format($hours, 1);

        $planSummary = app(\App\Services\DownloadQuota::class)->summary($user);
        $profileExpiry = $user->premium_until ?? $user->premium_expires_at ?? null;
        $profileExpiryCarbon = $profileExpiry ? \Illuminate\Support\Carbon::parse($profileExpiry) : null;
        $profileIsPremium = ($planSummary['unlimited'] ?? false)
            || ($profileExpiryCarbon ? $profileExpiryCarbon->isFuture() : (bool) ($user->is_premium ?? false));

        $activePayment = ($profileIsPremium && \Illuminate\Support\Facades\Schema::hasTable('payments'))
            ? \App\Models\Payment::with('plan')
                ->where('user_id', $user->id)
                ->where('status', 'paid')
                ->latest('paid_at')
                ->first()
            : null;

        $isYearlyPackage = false;
        if ($profileIsPremium) {
            $slugOrName = strtolower(($activePayment?->plan?->slug ?? '') . ' ' . ($activePayment?->plan?->name ?? ''));
            $daysLeft = $profileExpiryCarbon ? (int) now()->diffInDays($profileExpiryCarbon, false) : 0;
            $isYearlyPackage = str_contains($slugOrName, 'year')
                || str_contains($slugOrName, 'annual')
                || (($activePayment?->plan?->duration_days ?? 0) >= 300)
                || ($activePayment === null && $daysLeft > 60);
        }

        $activePlanLabel = $activePayment?->plan?->name
            ?? ($isYearlyPackage ? 'Premium Yearly (Annual)' : 'Premium Monthly');
    @endphp

    <div class="container">
        <div class="top-bar">
            <a href="{{ url('/') }}" class="back-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                AuraCinema Home
            </a>
        </div>

        <div class="banner {{ $profileIsPremium ? 'is-premium' : '' }}"></div>

        <div class="head">
            <div class="avatar-ring {{ $profileIsPremium ? 'is-premium' : '' }}"><div class="avatar">
                @if($user->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}">
                @else
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                @endif
            </div></div>

            <div class="who">
                <div class="name-row">
                    <h1 class="name">{{ $user->name }}</h1>
                    @if($profileIsPremium)
                        <span class="pro is-premium">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>
                            PREMIUM
                        </span>
                    @else
                        <span class="pro">MEMBER</span>
                    @endif
                </div>
                <p class="tagline">{{ $user->bio ?: "Ready for tonight's movie? 🍿" }}</p>
                <p class="email">{{ $user->email }}</p>

                @if($profileIsPremium)
                    <div class="congrats-card">
                        <div class="congrats-left">
                            <div class="crown-badge">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>
                            </div>
                            <div>
                                <div class="congrats-title">
                                    <span>🎉 Congratulations! ඔබ AuraCinema Premium සාමාජිකයෙකි</span>
                                    <span class="pkg-pill">{{ $isYearlyPackage ? 'Yearly Plan' : 'Monthly Plan' }}</span>
                                </div>
                                <p class="congrats-sub">
                                    Active Package: <strong style="color:#FBBF24">{{ $activePlanLabel }}</strong>
                                    @if($profileExpiryCarbon)
                                        &bull; Valid until <strong>{{ $profileExpiryCarbon->format('d M Y') }}</strong>
                                        ({{ max(1, (int) now()->diffInDays($profileExpiryCarbon, false)) }} days left)
                                    @endif
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('plans') }}" class="congrats-link">Manage Plan &rarr;</a>
                    </div>
                @endif

                <div class="actions">
                    <a href="{{ route('user.profile.edit') }}" class="btn btn-primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>
                        Edit profile
                    </a>
                    <a href="{{ url('/') }}" class="btn btn-ghost">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
                        Browse movies
                    </a>
                    @if(\Illuminate\Support\Facades\Route::has('request.create'))
                        <a href="{{ route('request.create') }}" class="btn btn-ghost">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                            Request a movie
                        </a>
                    @endif
                    <form method="POST" action="{{ route('user.logout') }}" style="display:inline">
                        @csrf
                        <button type="submit" class="btn btn-danger">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>
                            Logout
                        </button>
                    </form>
                </div>
            </div>

            <div class="stats">
                <button type="button" class="stat" data-go="watchlist"><b>{{ $watchlist->count() }}</b><span>Watchlist</span></button>
                <button type="button" class="stat" data-go="history"><b>{{ $history->count() }}</b><span>Watched</span></button>
                <div class="stat static"><b>{{ $hoursLabel }}</b><span>Hours</span></div>
            </div>

            <a href="{{ route('plans') }}" class="plan-card {{ $profileIsPremium ? 'is-premium' : '' }}">
                <span>
                    <b>{{ $profileIsPremium ? 'Premium plan · ' . $activePlanLabel . ' (' . ($isYearlyPackage ? 'Yearly' : 'Monthly') . ')' : 'Free plan' }}</b>
                    <small>
                        @if($profileIsPremium)
                            Unlimited downloads @if($profileExpiryCarbon) &middot; until {{ $profileExpiryCarbon->format('d M Y') }}@endif
                        @else
                            {{ $planSummary['remaining'] }} of {{ $planSummary['limit'] }} downloads left{{ $planSummary['period'] === 'month' ? ' this month' : '' }}
                        @endif
                    </small>
                </span>
                <em>{{ $profileIsPremium ? 'Manage' : 'Go Premium' }} &rarr;</em>
            </a>
        </div>

        <div class="tabs" role="tablist">
            <button type="button" class="tab" role="tab" data-tab="watchlist">♥ Watchlist <sup>{{ $watchlist->count() }}</sup></button>
            <button type="button" class="tab" role="tab" data-tab="history">◷ Watch History <sup>{{ $history->count() }}</sup></button>
        </div>

        {{-- Watchlist --}}
        <section data-panel="watchlist">
            <h2 class="panel-title"><i class="rose"></i><span>My Watchlist</span></h2>

            @if($watchlist->isEmpty())
                <div class="empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 00-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 00-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 000-7.8z"/></svg>
                    <p>Your watchlist is empty.<br>Tap "Add to Watchlist" on any movie page to save it here.</p>
                    <a href="{{ url('/') }}" class="btn btn-primary">Find something to watch</a>
                </div>
            @else
                <div class="grid">
                    @foreach($watchlist as $item)
                        <div class="card">
                            <form method="POST" action="{{ route('user.watchlist.toggle') }}">
                                @csrf
                                <input type="hidden" name="movie_id" value="{{ $item->movie_id }}">
                                <button type="submit" class="rm" title="Remove from watchlist">✕</button>
                            </form>
                            <a href="{{ url('/movies/' . $item->movie_id) }}">
                                <div class="poster">
                                    @if($item->poster_url)
                                        <img src="{{ $item->poster_url }}" alt="{{ $item->title }}" loading="lazy">
                                    @endif
                                    <span class="play"><svg viewBox="0 0 24 24" fill="#fff"><path d="M6 4l14 8-14 8z"/></svg></span>
                                </div>
                                <div class="meta">
                                    <div class="title">{{ $item->title }}</div>
                                    <div class="sub">
                                        <span class="chip">{{ strtoupper($item->type) }}</span>
                                        <span>{{ $item->year }}</span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Watch history --}}
        <section data-panel="history" hidden>
            <h2 class="panel-title"><i></i><span>My Watch History</span></h2>

            @if($history->isEmpty())
                <div class="empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <p>ඔයා තවම movies කිසිවක් බලලා නැහැ.</p>
                    <a href="{{ url('/') }}" class="btn btn-primary">Start watching</a>
                </div>
            @else
                <div class="grid">
                    @foreach($history as $item)
                        @php
                            $pct = $item->duration_seconds > 0
                                ? min(100, max(5, round(($item->position_seconds / $item->duration_seconds) * 100)))
                                : 0;
                        @endphp
                        <div class="card">
                            <form method="POST" action="{{ route('user.history.destroy', $item->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rm" title="Remove from history">✕</button>
                            </form>
                            <a href="{{ url('/movies/' . $item->movie_id) }}?t={{ $item->position_seconds }}">
                                <div class="poster">
                                    @if($item->poster_url)
                                        <img src="{{ $item->poster_url }}" alt="{{ $item->title }}" loading="lazy">
                                    @endif
                                    <span class="play"><svg viewBox="0 0 24 24" fill="#fff"><path d="M6 4l14 8-14 8z"/></svg></span>
                                    @if($pct > 0)
                                        <div class="progress"><i style="width: {{ $pct }}%"></i></div>
                                    @endif
                                </div>
                                <div class="meta">
                                    <div class="title">{{ $item->title }}</div>
                                    <div class="sub">
                                        <span class="chip">{{ strtoupper($item->type) }}{{ $item->episode_id > 0 ? ' • EP ' . $item->episode_id : '' }}</span>
                                        <span>{{ $pct > 0 ? $pct . '%' : '' }}</span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    @if(session('success'))
        <div class="toast" id="profileToast">{{ session('success') }}</div>
    @endif

    <script>
        (function () {
            var tabs = document.querySelectorAll('[data-tab]');
            var panels = document.querySelectorAll('[data-panel]');
            var stats = document.querySelectorAll('[data-go]');

            function show(name) {
                tabs.forEach(function (t) {
                    var on = t.getAttribute('data-tab') === name;
                    t.classList.toggle('active', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                stats.forEach(function (s) {
                    s.classList.toggle('active', s.getAttribute('data-go') === name);
                });
                panels.forEach(function (p) {
                    p.hidden = p.getAttribute('data-panel') !== name;
                });
                try { history.replaceState(null, '', '#' + name); sessionStorage.setItem('aura_profile_tab', name); } catch (e) {}
            }

            tabs.forEach(function (t) {
                t.addEventListener('click', function () { show(t.getAttribute('data-tab')); });
            });
            stats.forEach(function (s) {
                s.addEventListener('click', function () { show(s.getAttribute('data-go')); });
            });

            var saved = null;
            try { saved = sessionStorage.getItem('aura_profile_tab'); } catch (e) {}
            show(location.hash === '#history' ? 'history' : (location.hash === '#watchlist' ? 'watchlist' : (saved === 'history' ? 'history' : 'watchlist')));

            var toast = document.getElementById('profileToast');
            if (toast) {
                setTimeout(function () {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translate(-50%, 12px)';
                    setTimeout(function () { toast.remove(); }, 450);
                }, 5000);
            }
        })();
    </script>
</body>
</html>