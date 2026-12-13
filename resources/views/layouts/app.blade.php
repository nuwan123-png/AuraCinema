<!DOCTYPE html>
<html lang="en" data-theme="dark" data-sb="expanded">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b0e17">
    {{-- Installable web app: Android/desktop read the manifest, iPhone/iPad use the Apple tags ("Add to Home Screen"). --}}
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/images/pwa/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="AuraCinema">
    <meta name="apple-mobile-web-app-status-bar-style" content="black">
    {{-- Runs before first paint: restores the saved theme / sidebar state so the page never flashes the wrong colours. --}}
    <script>
        (function () {
            try {
                var r = document.documentElement;
                var t = localStorage.getItem('aura_theme');
                if (t === 'light' || t === 'dark') r.setAttribute('data-theme', t);
                if (localStorage.getItem('aura_sidebar') === 'collapsed') r.setAttribute('data-sb', 'collapsed');
            } catch (e) {}
            // Scroll-reveal is opt-in: only hide [data-reveal] blocks when scripts run and motion is allowed.
            if ('IntersectionObserver' in window && !(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) {
                document.documentElement.classList.add('js-reveal');
            }
        })();
    </script>
    @php
        $siteUrl = rtrim((string) config('auracinema.site_url'), '/');
        $defaultDescription = 'AuraCinema - browse movies, watch trailers and find full movies.';
    @endphp
    <title>@yield('title', 'AuraCinema') | Movies &amp; Trailers</title>
    <meta name="description" content="@yield('description', $defaultDescription)">
    <meta name="robots" content="@yield('robots', 'index,follow')">
    @if(config('auracinema.google_verification'))
        <meta name="google-site-verification" content="{{ config('auracinema.google_verification') }}">
    @endif
    <link rel="canonical" href="{{ $siteUrl.request()->getPathInfo() }}">
    <meta property="og:site_name" content="AuraCinema">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', 'AuraCinema')">
    <meta property="og:description" content="@yield('description', $defaultDescription)">
    <meta property="og:url" content="{{ $siteUrl.request()->getPathInfo() }}">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    @stack('jsonld')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        ['https://streamtape.com', 'https://tapecontent.net'].forEach(function (url) {
            var l = document.createElement('link');
            l.rel = 'preconnect';
            l.href = url;
            l.crossOrigin = 'anonymous';
            document.head.appendChild(l);
        });
    </script>
</head>

<body class="min-h-screen font-sans text-slate-100 antialiased selection:bg-orange-500 selection:text-white">

    @php
        $navType = request('type');
        $keepTypeLang = array_filter(['type' => request('type'), 'language' => request('language')]);
        $keepTypeGenreLang = array_filter(['type' => request('type'), 'genre' => request('genre'), 'language' => request('language')]);
        $sbItem = fn (bool $active) => 'sb-item'.($active ? ' is-active' : '');
        $sbTypeIcons = ['movie' => 'fa-clapperboard', 'series' => 'fa-tv', 'anime' => 'fa-wand-magic-sparkles'];
        $waRequest = 'https://wa.me/'.preg_replace('/\D/', '', (string) config('auracinema.whatsapp_number')).'?text='.rawurlencode("Hi AuraCinema, I'd like to request a movie: ");
        $isAdmin = (bool) request()->cookie('aura_admin');
    @endphp

    {{-- Phone top bar: opens the sidebar as a slide-out drawer. Hidden on tablets and desktops. --}}
    <header class="glass sticky top-0 z-40 flex items-center justify-between gap-3 border-x-0 border-t-0 px-4 py-2.5 md:hidden">
        <button type="button" data-sb-open aria-label="Open menu" class="sb-icon-btn"><i class="fa-solid fa-bars"></i></button>
        <a href="{{ route('home') }}" class="flex items-center gap-2" aria-label="AuraCinema home">
            <span class="h-3 w-3 rounded-full bg-gradient-to-br from-orange-400 to-orange-600 shadow-[0_0_14px_var(--color-orange-500)]"></span>
            <span class="text-lg font-extrabold tracking-tight">Aura<span class="text-orange-400">Cinema</span></span>
        </a>
        <div class="flex items-center gap-2">
            <button type="button" data-sb-open data-sb-focus-search aria-label="Search" class="sb-icon-btn"><i class="fa-solid fa-magnifying-glass"></i></button>
            <button type="button" data-theme-toggle aria-label="Switch light / dark theme" class="sb-icon-btn"><i class="fa-solid fa-circle-half-stroke"></i></button>
        </div>
    </header>

    <div id="sbOverlay" data-sb-close class="fixed inset-0 z-[72] hidden bg-black/60 md:hidden"></div>

    {{-- ============ Left sidebar ============ --}}
    <aside id="sidebar" class="aura-sidebar glass" aria-label="Main menu">
        <div class="sb-head flex items-center justify-between gap-2 px-3 pt-4">
            <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2.5" aria-label="AuraCinema home">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-2xl bg-gradient-to-br from-orange-400 to-orange-600 text-lg font-extrabold text-white shadow-lg shadow-orange-500/30">A</span>
                <span data-sb-label class="truncate text-lg font-extrabold tracking-tight">Aura<span class="text-orange-400">Cinema</span></span>
            </a>
            <button type="button" data-sb-collapse aria-label="Collapse or expand menu" class="sb-icon-btn hidden md:grid"><i class="fa-solid fa-angles-left" data-sb-collapse-icon></i></button>
            <button type="button" data-sb-close aria-label="Close menu" class="sb-icon-btn md:hidden"><i class="fa-solid fa-xmark"></i></button>
        </div>

        {{-- Live search (script in resources/js/app.js looks for [data-live-search], input[name=q], [data-live-results]) --}}
        <form action="{{ route('movies.index') }}" method="GET" role="search" data-live-search data-live-url="{{ route('search.live') }}" class="relative px-3 pt-4">
            <label for="q" class="sr-only">Search movies</label>
            <div data-sb-search-field class="relative">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-500"></i>
                <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Search movies" autocomplete="off"
                       role="combobox" aria-expanded="false" aria-controls="live-results" aria-autocomplete="list"
                       class="w-full rounded-2xl border border-white/10 bg-white/5 py-2.5 pl-9 pr-3 text-sm text-white placeholder-slate-500 transition focus:border-orange-400/70 focus:bg-white/10 focus:outline-none focus:ring-4 focus:ring-orange-500/15">
            </div>
            <button type="button" data-sb-search-toggle aria-label="Search" title="Search" class="sb-item hidden !justify-center"><i class="fa-solid fa-magnifying-glass w-5 text-center"></i></button>
            <div id="live-results" data-live-results role="listbox" hidden
                 class="glass-panel absolute left-3 right-3 top-full z-[80] mt-2 max-h-[70vh] overflow-y-auto md:left-full md:right-auto md:top-4 md:ml-4 md:mt-0 md:w-[26rem]"></div>
        </form>

        <nav class="sb-nav mt-4 flex-1 space-y-1 px-3 pb-3" aria-label="Primary">
            <a href="{{ route('home') }}" title="Home" class="{{ $sbItem(request()->routeIs('home') && ! $navType) }}">
                <i class="fa-solid fa-house w-5 text-center"></i><span data-sb-label>Home</span>
            </a>

            @foreach($globalNavTypes as $navKey => $navLabel)
                <a href="{{ route('movies.index', array_filter(['type' => $navKey, 'language' => request('language')])) }}" title="{{ $navLabel }}" class="{{ $sbItem($navType === $navKey) }}">
                    <i class="fa-solid {{ $sbTypeIcons[$navKey] ?? 'fa-film' }} w-5 text-center"></i><span data-sb-label>{{ $navLabel }}</span>
                </a>
            @endforeach

            <a href="{{ route('suggestions') }}" title="Suggestion" class="{{ $sbItem(request()->routeIs('suggestions')) }}">
                <i class="fa-solid fa-lightbulb w-5 text-center"></i><span data-sb-label>Suggestion</span>
            </a>

            <a href="{{ route('plans') }}" title="Premium" class="{{ $sbItem(request()->routeIs('plans')) }}">
                <i class="fa-solid fa-crown w-5 text-center text-amber-300"></i><span data-sb-label>Premium</span>
            </a>

            {{-- Genre --}}
            <details data-menu class="sb-menu">
                <summary class="{{ $sbItem((bool) request('genre')) }} cursor-pointer list-none [&::-webkit-details-marker]:hidden" title="Genre">
                    <i class="fa-solid fa-masks-theater w-5 text-center"></i><span data-sb-label>Genre</span>
                    <i data-sb-label class="fa-solid fa-chevron-down ml-auto text-[10px]"></i>
                </summary>
                <div class="sb-panel">
                    @foreach($globalNavGenres as $g)
                        <a href="{{ route('movies.index', array_merge($keepTypeLang, ['genre' => $g])) }}" class="menu-item {{ request('genre') === $g ? 'text-orange-400' : '' }}">{{ $g }}</a>
                    @endforeach
                </div>
            </details>

            {{-- Year --}}
            <details data-menu class="sb-menu">
                <summary class="{{ $sbItem((bool) request('year')) }} cursor-pointer list-none [&::-webkit-details-marker]:hidden" title="Year">
                    <i class="fa-solid fa-calendar-days w-5 text-center"></i><span data-sb-label>Year</span>
                    <i data-sb-label class="fa-solid fa-chevron-down ml-auto text-[10px]"></i>
                </summary>
                <div class="sb-panel sb-panel-years">
                    @if(request('year'))
                        <a href="{{ route('movies.index', $keepTypeGenreLang) }}" class="menu-item col-span-full text-center text-orange-400">All Years</a>
                    @endif
                    @foreach(range((int) date('Y') + 1, 1990) as $y)
                        <a href="{{ route('movies.index', array_merge($keepTypeGenreLang, ['year' => $y])) }}" class="menu-item text-center {{ (int) request('year') === $y ? 'text-orange-400' : '' }}">{{ $y }}</a>
                    @endforeach
                </div>
            </details>

            <a href="{{ $waRequest }}" target="_blank" rel="noopener" title="Request a movie" class="sb-item">
                <i class="fa-brands fa-whatsapp w-5 text-center text-emerald-400"></i><span data-sb-label>Request</span>
            </a>

            @if($isAdmin)
                <p data-sb-label class="px-3 pb-1 pt-4 text-[10px] font-extrabold uppercase tracking-widest text-slate-500">Admin</p>
                <div data-sb-admin-rule class="mx-2 my-3 hidden border-t border-white/10"></div>
                <a href="{{ route('movies.incomplete') }}" title="Incomplete" class="{{ $sbItem(request()->routeIs('movies.incomplete')) }}"><i class="fa-solid fa-triangle-exclamation w-5 text-center"></i><span data-sb-label>Incomplete</span></a>
                <a href="{{ route('requests.index') }}" title="Requests" class="{{ $sbItem(request()->routeIs('requests.index')) }}"><i class="fa-solid fa-inbox w-5 text-center"></i><span data-sb-label>Requests</span></a>
                <a href="{{ route('admin.stats') }}" title="Stats" class="{{ $sbItem(request()->routeIs('admin.stats')) }}"><i class="fa-solid fa-chart-line w-5 text-center"></i><span data-sb-label>Stats</span></a>
                <a href="{{ route('admin.users') }}" title="Users" class="{{ $sbItem(request()->routeIs('admin.users')) }}"><i class="fa-solid fa-users w-5 text-center"></i><span data-sb-label>Users</span></a>
                <a href="{{ route('movies.create') }}" title="Add movie" class="btn-aura mt-2 w-full !rounded-2xl !py-2.5"><i class="fa-solid fa-plus"></i><span data-sb-label>Add movie</span></a>
                @php($isAppUpdating = \App\Models\AppSetting::getValue('app_update_active', '0') === '1')
<form method="POST" action="{{ route('admin.app-update.toggle') }}" class="inline-flex">
    @csrf
    <button type="submit"
            class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-bold transition {{ $isAppUpdating ? 'border-amber-400 bg-amber-500/20 text-amber-300 animate-pulse' : 'border-white/15 bg-white/5 text-slate-300 hover:border-sky-400' }}">
        <i class="fa-solid fa-rotate text-[11px]"></i>
        <span>App Update: {{ $isAppUpdating ? 'ON' : 'OFF' }}</span>
    </button>
</form>
            @endif
        </nav>

        <div class="relative space-y-1 border-t border-white/10 p-3">
            <button type="button" data-theme-toggle title="Switch light / dark theme" class="sb-item w-full">
                <i class="fa-solid fa-moon w-5 text-center" data-theme-icon-dark></i>
                <i class="fa-solid fa-sun w-5 text-center" data-theme-icon-light></i>
                <span data-sb-label data-theme-label>Theme</span>
            </button>

            @auth
                <button type="button" onclick="toggleWebProfileMenu(event)" title="{{ auth()->user()->name }}" class="sb-item w-full">
                    <span class="grid h-7 w-7 shrink-0 place-items-center overflow-hidden rounded-full bg-gradient-to-br from-orange-500 to-orange-600 text-xs font-extrabold text-white">
                        @if(auth()->user()->avatarUrl())
                            <img src="{{ auth()->user()->avatarUrl() }}" alt="" class="h-full w-full object-cover">
                        @else
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        @endif
                    </span>
                    <span data-sb-label class="min-w-0 flex-1 truncate text-left">{{ auth()->user()->name }}</span>
                    <i data-sb-label class="fa-solid fa-chevron-up text-[10px]"></i>
                </button>
                <div id="webProfileDropdown" class="glass-panel absolute bottom-full left-3 right-3 z-[80] mb-2 hidden p-2 md:left-auto md:right-auto md:w-60">
                    <div class="mb-1.5 border-b border-white/10 px-3 py-2">
                        <div class="truncate text-xs font-extrabold text-white">{{ auth()->user()->name }}</div>
                        <div class="truncate text-[11px] text-slate-400">{{ auth()->user()->email }}</div>
                    </div>
                    <a href="{{ route('user.profile') }}" class="menu-item flex items-center gap-2.5 !px-3 !py-2 text-xs font-semibold">
                        <i class="fa-solid fa-user text-orange-400"></i><span>My Profile &amp; History</span>
                    </a>
                    <a href="{{ route('user.profile.edit') }}" class="menu-item flex items-center gap-2.5 !px-3 !py-2 text-xs font-semibold">
                        <i class="fa-solid fa-user-pen text-sky-400"></i><span>Edit Profile</span>
                    </a>
                    <form method="POST" action="{{ route('user.logout') }}" class="mt-0.5">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-left text-xs font-semibold text-rose-400 transition hover:bg-rose-500/15">
                            <i class="fa-solid fa-right-from-bracket"></i><span>Logout</span>
                        </button>
                    </form>
                </div>
            @else
                <a href="{{ route('user.auth') }}" title="Sign In" class="btn-aura w-full !rounded-2xl !py-2.5">
                    <i class="fa-solid fa-circle-user"></i><span data-sb-label>Sign In</span>
                </a>
            @endauth
        </div>
    </aside>

    <div class="aura-shell flex min-h-screen min-w-0 flex-col">
    <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6">
        @if(session('success'))
            <div data-autoclose="5000" class="mb-6 flex items-center gap-2 rounded-md border border-emerald-500/30 bg-emerald-500/10 p-3 text-sm text-emerald-300" role="status">
                <i class="fa-solid fa-circle-check"></i><span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div data-autoclose="5000" class="mb-6 rounded-md border border-rose-500/30 bg-rose-500/10 p-3 text-sm text-rose-300" role="alert">
                <p class="mb-1 font-semibold">Please fix the following:</p>
                <ul class="list-disc space-y-0.5 pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- AuraCinema App Install Popup -->
<div id="appInstallPopup" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.75); z-index:9999; align-items:center; justify-content:center; padding:16px; backdrop-filter:blur(4px);">
    <div style="background:#14141B; border:1px solid rgba(255,255,255,0.12); border-radius:16px; max-width:360px; width:100%; padding:22px; text-align:center; color:#fff; box-shadow:0 20px 40px rgba(0,0,0,0.6); position:relative;">
        
        <button onclick="closeAppPopup()" aria-label="Close" style="position:absolute; top:12px; right:14px; background:none; border:none; color:#9ca3af; font-size:20px; cursor:pointer;">✕</button>

        <div style="width:56px; height:56px; margin:0 auto 12px; background:rgba(255,159,28,0.15); border:1px solid #FF9F1C; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:26px;">
            📱
        </div>

        <h3 style="margin:0 0 6px; font-size:18px; font-weight:800; color:#fff;">
            AuraCinema Android App
        </h3>
        <p style="margin:0 0 18px; font-size:13px; color:#9ca3af; line-height:1.5;">
            Ads නැතුව, ඉක්මනින් Movies, Dramas සහ Anime බලන්න අපේ Official Android App එක දැන්ම Install කරගන්න.
        </p>

        <!-- ඔයාගේ R2 APK Direct Link එක මෙතනට දාන්න -->
        <a href="https://pub-63df71478cdb4786a59eae41e51254b1.r2.dev/gallery/AuraCinema-v1.5.0.apk"
           download="AuraCinema-Latest.apk"
           onclick="markAppDownloaded()"
           style="display:block; width:100%; background:#FF9F1C; color:#000; font-weight:800; font-size:14px; padding:12px 16px; border-radius:10px; text-decoration:none; margin-bottom:10px;">
            ⬇ Install App (Latest APK)
        </a>

        <button onclick="closeAppPopup()" style="background:none; border:none; color:#6b7280; font-size:12px; cursor:pointer;">
            පසුව Install කරන්නම්
        </button>
    </div>
</div>

    <footer class="mt-10 border-t border-white/10 py-10 text-center text-xs text-slate-500">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-extrabold text-white">
            <span class="h-2.5 w-2.5 rounded-full bg-gradient-to-br from-orange-400 to-orange-600 shadow-[0_0_12px_var(--color-orange-500)]"></span>
            <span>Aura<span class="text-orange-400">Cinema</span></span>
        </a>
        <p class="mt-3">&copy; {{ date('Y') }} AuraCinema. Built with Laravel.</p>
        <p class="mt-2"><a href="{{ route('movies.create') }}" class="transition hover:text-orange-300">Admin</a></p>
    </footer>
    </div>{{-- /.aura-shell --}}

@if(request()->routeIs('home'))
        <!-- Centered Welcome Notice Modal -->
        <div id="auraWelcomePopup" data-autoclose="5000"
             onclick="if (event.target === this) closeAuraPopup()"
             style="position: fixed; inset: 0; z-index: 9999; display: none; align-items: center; justify-content: center; background: rgba(0, 0, 0, 0.78); backdrop-filter: blur(6px); padding: 1rem;">
            <div class="on-dark relative w-full overflow-hidden rounded-3xl border border-orange-500/35 bg-[#12121a] p-5 text-slate-200 shadow-2xl shadow-black/90"
                 style="max-width: 26rem; width: 100%;">
                <div class="absolute inset-x-0 top-0 h-1.5 bg-gradient-to-r from-orange-500 via-amber-400 to-emerald-400"></div>

                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-orange-500"></span>
                        <span class="text-xs font-extrabold uppercase tracking-wider text-orange-400">AuraCinema දැනුම්දීමයි</span>
                    </div>
                    <button type="button" onclick="closeAuraPopup()" aria-label="Close"
                            class="cursor-pointer flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white/10 text-xs text-slate-300 transition hover:bg-orange-500 hover:text-white">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="mt-4 space-y-2.5">
                    {{-- Message 1: Brave Browser Notice --}}
                    <div class="flex items-start gap-2.5 rounded-xl border border-white/10 bg-white/[0.03] px-3.5 py-3 text-sm leading-relaxed text-slate-200">
                        <i class="fa-solid fa-shield-halved mt-1 shrink-0 text-emerald-400"></i>
                        <p>
                            <span class="font-bold text-amber-300">Brave Browser</span> එක use කරන්න Ads නැතුව බලන්න <span class="font-bold text-emerald-400">(අනිවාර්යයෙන්)</span>.
                        </p>
                    </div>

                    {{-- Message 2: Watch Now Sinhala Sub Notice --}}
                    <div class="flex items-start gap-2.5 rounded-xl border border-white/10 bg-white/[0.03] px-3.5 py-3 text-sm leading-relaxed text-slate-200">
                        <i class="fa-solid fa-closed-captioning mt-1 shrink-0 text-purple-400"></i>
                        <p>
                            <span class="font-bold text-amber-300">Watch now</span> player එකෙන් සිංහල sub එක්කම බලන්න පුළුවන්.
                        </p>
                    </div>
                </div>

                <div class="mt-4 flex items-center gap-2.5">
                    <button type="button" onclick="goToWatchWithSub()"
                            class="cursor-pointer flex-1 rounded-xl bg-emerald-500 py-2.5 text-center text-xs font-bold text-zinc-950 transition hover:bg-emerald-400">
                        <i class="fa-solid fa-closed-captioning mr-1"></i> Watch with sub
                    </button>
                    <button type="button" onclick="closeAuraPopup()"
                            class="cursor-pointer flex-1 rounded-xl bg-orange-500 py-2.5 text-center text-xs font-bold text-white transition hover:bg-orange-400">
                        හරි, තේරුණා
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- iPhone / iPad hint: shown only in a browser (not inside the installed app), once dismissed it stays hidden. --}}
    <div id="auraIosInstall" hidden role="dialog" aria-label="Add AuraCinema to your Home Screen"
         style="position: fixed; left: 0.75rem; right: 0.75rem; bottom: calc(0.75rem + env(safe-area-inset-bottom)); z-index: 9000; max-width: 26rem; margin: 0 auto;"
         class="on-dark rounded-2xl border border-white/15 bg-[#12121a]/95 p-3.5 text-slate-200 shadow-2xl shadow-black/80">
        <div class="flex items-start gap-3">
            <img src="/images/pwa/icon-192.png" alt="" width="44" height="44" class="h-11 w-11 shrink-0 rounded-xl">
            <div class="min-w-0 flex-1 text-sm leading-snug">
                <p class="font-bold text-white">AuraCinema App එකක් ලෙස දාගන්න</p>
                <p class="mt-0.5 text-xs text-slate-300">
                    Safari හි <span class="font-bold text-amber-300">Share</span>
                    <span aria-hidden="true">⬆️</span> ඔබා
                    <span class="font-bold text-emerald-400">Add to Home Screen</span> තෝරන්න.
                </p>
            </div>
            <button type="button" id="auraIosInstallClose" aria-label="Close"
                    class="cursor-pointer flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white/10 text-xs text-slate-300 hover:bg-orange-500 hover:text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    <script>
        // iPhone/iPad install hint (iOS has no install button, so we show where to tap).
        (function () {
            var box = document.getElementById('auraIosInstall');
            if (!box) return;
            var ua = navigator.userAgent || '';
            var isIos = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
            var installed = window.navigator.standalone === true ||
                (window.matchMedia && matchMedia('(display-mode: standalone)').matches);
            var dismissed = false;
            try { dismissed = localStorage.getItem('aura_ios_install_hidden') === '1'; } catch (e) {}
            if (!isIos || installed || dismissed) return;
            setTimeout(function () { box.hidden = false; }, 8000); // after the welcome notice
            document.getElementById('auraIosInstallClose').addEventListener('click', function () {
                box.hidden = true;
                try { localStorage.setItem('aura_ios_install_hidden', '1'); } catch (e) {}
            });
        })();
    </script>

    <script>
        // Welcome notice: only the first time the website opens in this tab/visit. Coming back to Home later does not show it again.
        (function () {
            var popup = document.getElementById('auraWelcomePopup');
            if (!popup) return;
            var seen = false;
            try {
                seen = sessionStorage.getItem('aura_welcome_seen') === '1';
                sessionStorage.setItem('aura_welcome_seen', '1');
            } catch (e) {}
            if (seen) popup.remove();
            else popup.style.display = 'flex';
        })();

        function closeAuraPopup() {
            const popup = document.getElementById('auraWelcomePopup');
            if (popup) {
                popup.style.display = 'none';
                popup.remove();
            }
        }

        function goToWatchWithSub() {
            closeAuraPopup();
            const section = document.getElementById('watch-with-sub-section');
            if (section) {
                section.scrollIntoView({ behavior: 'smooth' });
            } else {
                window.location.href = "{{ route('home') }}#watch-with-sub-section";
            }
        }

        // ---- Theme + sidebar (state saved in localStorage; the head script restores it before paint) ----
        (function () {
            var root = document.documentElement;
            var save = function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} };
            var meta = document.querySelector('meta[name="theme-color"]');
            var paintTheme = function () {
                var light = root.getAttribute('data-theme') === 'light';
                if (meta) meta.setAttribute('content', light ? '#f5f3ff' : '#0b0e17');
                document.querySelectorAll('[data-theme-label]').forEach(function (el) { el.textContent = light ? 'Dark mode' : 'Light mode'; });
            };
            paintTheme();
            document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
                    root.setAttribute('data-theme', next);
                    save('aura_theme', next);
                    paintTheme();
                });
            });

            var collapse = document.querySelector('[data-sb-collapse]');
            if (collapse) collapse.addEventListener('click', function () {
                var next = root.getAttribute('data-sb') === 'collapsed' ? 'expanded' : 'collapsed';
                root.setAttribute('data-sb', next);
                save('aura_sidebar', next);
            });

            var closeDrawer = function () {
                root.classList.remove('sb-open');
                var ov = document.getElementById('sbOverlay');
                if (ov) ov.classList.add('hidden');
            };
            var openDrawer = function () {
                root.classList.add('sb-open');
                var ov = document.getElementById('sbOverlay');
                if (ov) ov.classList.remove('hidden');
            };
            document.querySelectorAll('[data-sb-open]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    openDrawer();
                    if (btn.hasAttribute('data-sb-focus-search')) setTimeout(function () { document.getElementById('q').focus(); }, 60);
                });
            });
            document.querySelectorAll('[data-sb-close]').forEach(function (el) { el.addEventListener('click', closeDrawer); });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeDrawer();
                    closeAuraPopup();
                }
            });

            // Collapsed (icons only): the search icon re-opens the full sidebar and focuses the box.
            var searchToggle = document.querySelector('[data-sb-search-toggle]');
            if (searchToggle) searchToggle.addEventListener('click', function () {
                root.setAttribute('data-sb', 'expanded');
                save('aura_sidebar', 'expanded');
                setTimeout(function () { document.getElementById('q').focus(); }, 60);
            });
        })();

        function toggleWebProfileMenu(event) {
            event.stopPropagation();
            const menu = document.getElementById('webProfileDropdown');
            if (menu) menu.classList.toggle('hidden');
        }

        document.addEventListener('click', function () {
            const menu = document.getElementById('webProfileDropdown');
            if (menu) menu.classList.add('hidden');
        });
    </script>

    <script>
    (function () {
        const POPUP_KEY = 'auracinema_app_popup_dismissed';
        const HIDE_HOURS = 24; // Close කළොත් පැය 24ක් යනකම් ආයේ පෙන්වන්නේ නෑ

        const dismissedAt = localStorage.getItem(POPUP_KEY);
        const now = Date.now();

        if (!dismissedAt || (now - parseInt(dismissedAt, 10)) > HIDE_HOURS * 60 * 60 * 1000) {
            setTimeout(() => {
                const popup = document.getElementById('appInstallPopup');
                if (popup) popup.style.display = 'flex';
            }, 2500); // Site එක load වෙලා තත්පර 2.5කින් පෙන්වයි
        }
    })();

    function closeAppPopup() {
        localStorage.setItem('auracinema_app_popup_dismissed', Date.now().toString());
        const popup = document.getElementById('appInstallPopup');
        if (popup) popup.style.display = 'none';
    }

    function markAppDownloaded() {
        localStorage.setItem('auracinema_app_popup_dismissed', Date.now().toString());
    }
</script>

    @stack('modals')
</body>
</html>