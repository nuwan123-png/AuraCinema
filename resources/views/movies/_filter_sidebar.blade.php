{{-- Right-hand filter box: Genres, Release year, Languages. Same look as the rest of the site. --}}
@php
    $sidebar = \App\Support\FilterSidebar::data();
    $link = fn (array $q) => route('movies.index', array_filter($q, fn ($v) => $v !== null && $v !== ''));
    $activeGenre = request('genre');
    $activeYear = (int) request('year', 0);
    $activeLang = request('language');
@endphp

<aside class="space-y-5 lg:sticky lg:top-24 lg:self-start" aria-label="Filter by genre, year and language">
    @if(! empty($sidebar['genres']))
        <section class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
            <h2 class="mb-3 text-sm font-extrabold uppercase tracking-wide text-white"><i class="fa-solid fa-masks-theater mr-1.5 text-orange-400"></i> Genres</h2>
            <ul class="max-h-80 space-y-0.5 overflow-y-auto pr-1 text-sm">
                @foreach($sidebar['genres'] as $name => $count)
                    @php($on = $activeGenre === $name)
                    <li>
                        <a href="{{ $link(['genre' => $name]) }}"
                           class="flex items-center justify-between rounded-md px-2 py-1.5 transition {{ $on ? 'bg-gradient-to-r from-orange-500 to-amber-500 font-semibold text-white' : 'text-slate-300 hover:bg-orange-500/10 hover:text-orange-200' }}">
                            <span>{{ $name }}</span>
                            <span class="text-xs {{ $on ? 'text-white/90' : 'text-slate-500' }}">{{ $count }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if(! empty($sidebar['years']))
        <section class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
            <h2 class="mb-3 text-sm font-extrabold uppercase tracking-wide text-white"><i class="fa-regular fa-calendar mr-1.5 text-orange-400"></i> Release year</h2>
            <div class="grid max-h-56 grid-cols-3 gap-2 overflow-y-auto pr-1 text-xs">
                @foreach($sidebar['years'] as $yr => $count)
                    @php($on = $activeYear === (int) $yr)
                    <a href="{{ $link(['year' => $yr]) }}" title="{{ $count }} title{{ $count === 1 ? '' : 's' }}"
                       class="rounded-md border px-2 py-1.5 text-center font-semibold transition {{ $on ? 'border-orange-400 bg-gradient-to-r from-orange-500 to-amber-500 text-white' : 'border-white/10 bg-white/5 text-slate-300 hover:border-orange-400/50 hover:bg-orange-500/10 hover:text-orange-200' }}">{{ $yr }}</a>
                @endforeach
            </div>
        </section>
    @endif

    @if(! empty($sidebar['languages']))
        <section class="rounded-xl border border-white/10 bg-white/[0.03] p-4">
            <h2 class="mb-3 text-sm font-extrabold uppercase tracking-wide text-white"><i class="fa-solid fa-language mr-1.5 text-orange-400"></i> Languages</h2>
            <ul class="space-y-0.5 text-sm">
                @foreach($sidebar['languages'] as $name => $count)
                    @php($on = $activeLang === $name)
                    <li>
                        <a href="{{ $link(['language' => $name]) }}"
                           class="flex items-center justify-between rounded-md px-2 py-1.5 transition {{ $on ? 'bg-gradient-to-r from-orange-500 to-amber-500 font-semibold text-white' : 'text-slate-300 hover:bg-orange-500/10 hover:text-orange-200' }}">
                            <span>{{ $name }}</span>
                            <span class="text-xs {{ $on ? 'text-white/90' : 'text-slate-500' }}">{{ $count }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</aside>
