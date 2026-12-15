@php
    $movie = $movie ?? null;
    $hasEpisodes = (string) old('has_episodes', ($movie && $movie->episodes->isNotEmpty()) ? '1' : '0') === '1';
    $episodeRows = old('episodes') !== null
        ? array_values((array) old('episodes'))
        : ($movie ? $movie->episodes->map(fn ($e) => [
            'number' => $e->number,
            'url' => $e->url,
            'subtitle_url' => $e->subtitle_url,
            'download_url' => $e->download_url,
            'telegram_url' => $e->telegram_url,
        ])->all() : []);

    $popularTags = ['romantic', 'family', 'dubbed', 'new release', 'top rated', 'classic'];
    $genreTags = ['action', 'adventure', 'animation', 'comedy', 'crime', 'documentary', 'drama', 'fantasy', 'horror', 'mystery', 'romance', 'sci-fi', 'thriller', 'war'];
    $languageTags = ['hindi', 'tamil', 'malayalam', 'telugu', 'kannada', 'english', 'sinhala', 'korean', 'japanese', 'chinese'];
    $yearTags = range((int) date('Y') + 1, 2000);
@endphp

{{-- Type decides which menu the title appears under (Movies / Drama / Series / Anime) --}}
<div>
    <label for="type" class="mb-1.5 block text-xs font-semibold text-slate-300">Type</label>
    <select id="type" name="type" class="w-full rounded-md border border-white/10 bg-black/30 px-3 py-2.5 text-sm text-white focus:border-orange-400/60 focus:outline-none">
        @foreach(config('auracinema.types') as $typeKey => $typeLabel)
            <option value="{{ $typeKey }}" @selected(old('type', $movie?->type ?? 'movie') === $typeKey)>{{ $typeLabel }}</option>
        @endforeach
    </select>
    @error('type') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
</div>

<div>
    <label for="title" class="mb-1.5 block text-xs font-semibold text-slate-300">Title</label>
    <input id="title" type="text" name="title" required maxlength="255" value="{{ old('title', $movie?->title) }}" class="w-full rounded-md border border-white/10 bg-black/30 px-3 py-2.5 text-sm text-white focus:border-orange-400/60 focus:outline-none">
</div>

<div>
    <label for="language" class="mb-1.5 block text-xs font-semibold text-slate-300">Language</label>
    <select id="language" name="language" class="w-full rounded-md border border-white/10 bg-black/30 px-3 py-2.5 text-sm text-white focus:border-orange-400/60 focus:outline-none">
        <option value="">-- Select language --</option>
        @foreach(config('auracinema.languages') as $lang)
            <option value="{{ $lang }}" @selected(old('language', $movie?->language) === $lang)>{{ $lang }}</option>
        @endforeach
    </select>
    @error('language') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
</div>

{{-- Keywords & Quick-add buttons --}}
<div class="space-y-2">
    <label for="tags" class="block text-xs font-semibold text-slate-300">Keywords <span class="text-slate-500">(comma separated; each one becomes a clickable filter)</span></label>
    <input id="tags" type="text" name="tags" value="{{ old('tags', is_array($movie?->tags) ? implode(', ', $movie->tags) : $movie?->tags) }}" placeholder="romantic, dubbed, 2026, sinhala" class="w-full rounded-md border border-white/10 bg-black/30 px-3 py-2.5 text-sm text-white focus:border-orange-400/60 focus:outline-none">

    <div class="space-y-2 rounded-md border border-white/5 bg-white/[0.01] p-3 text-xs">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="mr-1 text-[11px] font-semibold text-slate-400">Popular:</span>
            @foreach($popularTags as $t)
                <button type="button" data-tag-add="{{ $t }}" class="rounded bg-white/5 px-2 py-1 text-slate-300 transition hover:bg-white/15 hover:text-white">+ {{ $t }}</button>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-1.5 border-t border-white/5 pt-2">
            <span class="mr-1 text-[11px] font-semibold text-slate-400">Genres:</span>
            @foreach($genreTags as $t)
                <button type="button" data-tag-add="{{ $t }}" class="rounded bg-white/5 px-2 py-1 text-slate-300 transition hover:bg-white/15 hover:text-white">+ {{ $t }}</button>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-1.5 border-t border-white/5 pt-2">
            <span class="mr-1 text-[11px] font-semibold text-slate-400">Languages:</span>
            @foreach($languageTags as $t)
                <button type="button" data-tag-add="{{ $t }}" class="rounded bg-white/5 px-2 py-1 text-slate-300 transition hover:bg-white/15 hover:text-white">+ {{ $t }}</button>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-1.5 border-t border-white/5 pt-2">
            <span class="mr-1 text-[11px] font-semibold text-slate-400">Years:</span>
            @foreach($yearTags as $t)
                <button type="button" data-tag-add="{{ $t }}" class="rounded bg-white/5 px-2 py-1 text-slate-300 transition hover:bg-white/15 hover:text-white">+ {{ $t }}</button>
            @endforeach
        </div>
    </div>
</div>

<div>
    <label for="description" class="mb-1.5 block text-xs font-semibold text-slate-300">Description</label>
    <textarea id="description" name="description" rows="4" maxlength="5000" class="w-full rounded-md border border-white/10 bg-black/30 px-3 py-2.5 text-sm text-white focus:border-orange-400/60 focus:outline-none">{{ old('description', $movie?->description) }}</textarea>
</div>

<div>
    <label for="image" class="mb-1.5 block text-xs font-semibold text-slate-300">Poster (JPG / PNG / WebP, max 10MB &mdash; resized automatically)</label>
    @if($movie?->image)
        <img src="{{ $movie->poster_url }}" alt="" width="40" height="60" loading="lazy" class="mb-2 h-14 w-10 rounded object-cover ring-1 ring-white/10">
    @endif
    <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="w-full rounded-md border border-white/10 bg-black/30 p-2 text-xs text-slate-400">
</div>

<div>
    <label for="trailer_embed_url" class="mb-1.5 block text-xs font-semibold text-slate-300">
        <i class="fa-brands fa-youtube text-rose-500"></i> YouTube Trailer Link
    </label>
    <input id="trailer_embed_url"
           type="url"
           name="trailer_embed_url"
           maxlength="500"
           value="{{ old('trailer_embed_url', $movie?->trailer_embed_url) }}"
           placeholder="https://www.youtube.com/watch?v=... or https://youtu.be/..."
           class="w-full rounded-md border border-white/10 bg-black/30 px-3 py-2.5 text-sm text-white focus:border-orange-400/60 focus:outline-none">
    <p class="mt-1 text-xs text-slate-500">Paste any YouTube trailer link. It will play inside the Trailer popup.</p>
    @error('trailer_embed_url') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
</div>

<div>
    <label for="trailer" class="mb-1.5 block text-xs font-semibold text-slate-300">Trailer File (MP4 / WebM / MOV / MKV, max 30MB &mdash; optional if YouTube link is added)</label>
    @if($movie?->trailer_url)
        <p class="mb-2 text-xs text-sky-400"><i class="fa-solid fa-film"></i> A trailer is already uploaded. Choose a file only to replace it.</p>
    @endif
    <input id="trailer" type="file" name="trailer" accept="video/mp4,video/webm,video/quicktime,video/x-matroska" class="w-full rounded-md border border-white/10 bg-black/30 p-2 text-xs text-slate-400">
</div>

{{-- Gallery --}}
@php
    $galleryItems = $movie?->gallery_items ?? [];
    $castRows = old('cast') !== null
        ? array_values((array) old('cast'))
        : collect($movie?->cast_members ?: [])->map(fn ($c) => ['name' => $c['name'] ?? '', 'role' => $c['role'] ?? '', 'existing_photo' => $c['photo'] ?? ''])->all();
@endphp
<div class="rounded-md border border-white/10 bg-black/20 p-3">
    <p class="mb-1 text-xs font-semibold text-slate-300"><i class="fa-solid fa-images text-orange-400"></i> Gallery pictures (JPG / PNG / WebP, up to 12, max 10MB each &mdash; resized automatically)</p>
    @if($galleryItems)
        <div class="mb-3 grid grid-cols-3 gap-2 sm:grid-cols-4">
            @foreach($galleryItems as $item)
                <label class="block cursor-pointer text-center text-[11px] text-slate-400">
                    <img src="{{ $item['url'] }}" alt="" width="160" height="90" loading="lazy" class="mb-1 aspect-video w-full rounded object-cover ring-1 ring-white/10">
                    <input type="checkbox" name="gallery_remove[]" value="{{ $item['path'] }}" class="mr-1 accent-rose-500"> Remove
                </label>
            @endforeach
        </div>
    @endif
    <input id="gallery_new" type="file" name="gallery_new[]" multiple accept="image/jpeg,image/png,image/webp" class="w-full rounded-md border border-white/10 bg-black/30 p-2 text-xs text-slate-400">
    @error('gallery_new') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
    @error('gallery_new.*') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
</div>

{{-- Cast --}}
<div class="rounded-md border border-white/10 bg-black/20 p-3" data-cast-panel>
    <p class="mb-2 text-xs font-semibold text-slate-300"><i class="fa-solid fa-users text-orange-400"></i> Cast (up to 24, photos resized automatically)</p>
    <div data-cast-list class="space-y-2">
        @foreach($castRows as $i => $row)
            @include('movies._cast_row', [
                'i' => $i,
                'name' => $row['name'] ?? '',
                'role' => $row['role'] ?? '',
                'photo' => $row['existing_photo'] ?? '',
                'photoUrl' => !empty($row['existing_photo']) ? \App\Support\MediaStore::url($row['existing_photo']) : null,
            ])
        @endforeach
    </div>
    <template data-cast-template>
        @include('movies._cast_row', ['i' => '__i__', 'name' => '', 'role' => '', 'photo' => '', 'photoUrl' => null])
    </template>
    <button type="button" data-cast-add class="mt-2 rounded-md bg-white/10 px-3 py-2 text-xs font-semibold text-white hover:bg-white/20"><i class="fa-solid fa-plus"></i> Add cast member</button>
    @error('cast') <span class="block text-xs text-rose-500">{{ $message }}</span> @enderror
    @error('cast.*') <span class="block text-xs text-rose-500">{{ $message }}</span> @enderror
</div>

{{-- Watch with sub Checkbox --}}
<div class="rounded-md border border-emerald-500/30 bg-emerald-500/10 p-3">
    <input type="hidden" name="watch_with_sub" value="0">
    <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-emerald-200">
        <input type="checkbox"
               name="watch_with_sub"
               value="1"
               @checked(old('watch_with_sub', $movie?->watch_with_sub ?? request()->boolean('watch_with_sub')))
               class="h-4 w-4 accent-emerald-500">
        <i class="fa-solid fa-closed-captioning"></i> Watch with sub (Sub එක්කම online බලන්න පුළුවන් ලැයිස්තුවට දමන්න)
    </label>
</div>

{{-- Ads Free Checkbox --}}
<div class="rounded-md border border-sky-500/30 bg-sky-500/10 p-3">
    <input type="hidden" name="is_ad_free" value="0">
    <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-sky-200">
        <input type="checkbox"
               name="is_ad_free"
               value="1"
               @checked(old('is_ad_free', $movie?->is_ad_free ?? request()->boolean('is_ad_free')))
               class="h-4 w-4 accent-sky-500">
        <i class="fa-solid fa-bolt text-sky-400"></i> Ads Free (Ads නැතුව online බලන්න පුළුවන් ලැයිස්තුවට දමන්න)
    </label>
    <p class="mt-1 text-[11px] text-sky-200/70">Use an R2 .mp4 made with <b>H.264 video + AAC audio</b> (run <code>tools/r2-ready.ps1</code> / <code>.sh</code> on the file first). H.265 / 10-bit files play sound only on most phones.</p>
</div>

{{-- Episodes --}}
<div class="rounded-md border border-white/10 bg-black/20 p-3">
    <input type="hidden" name="has_episodes" value="0">
    <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-slate-200">
        <input type="checkbox" id="has_episodes" name="has_episodes" value="1" data-episodes-toggle @checked($hasEpisodes) class="h-4 w-4 accent-orange-500">
        This title has episodes
    </label>
    <p class="mt-1 text-xs text-slate-500">Tick this for a series or anime, then add a Cloudflare R2 (.mp4) or Streamtape embed link, subtitle link, download link, and Telegram link for each episode.</p>

    <div data-episodes-panel id="episodes_ui" class="{{ $hasEpisodes ? '' : 'hidden' }} mt-4 space-y-3">
        <div data-episode-list class="space-y-2">
            @foreach($episodeRows as $i => $row)
                @include('movies._episode_row', [
                    'i' => $i,
                    'number' => $row['number'] ?? '',
                    'url' => $row['url'] ?? '',
                    'subtitle' => $row['subtitle_url'] ?? '',
                    'download' => $row['download_url'] ?? '',
                    'telegram' => $row['telegram_url'] ?? '',
                ])
            @endforeach
        </div>

        <template data-episode-template>
            @include('movies._episode_row', [
                'i' => '__i__',
                'number' => '',
                'url' => '',
                'subtitle' => '',
                'download' => '',
                'telegram' => '',
            ])
        </template>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-episode-add class="rounded-md bg-white/10 px-3 py-2 text-xs font-semibold text-white hover:bg-white/20"><i class="fa-solid fa-plus"></i> Add episode</button>
            <span class="text-xs text-slate-500">or add</span>
            <input type="number" min="1" max="200" value="12" data-episode-bulk-count aria-label="How many episode rows to add" class="w-16 rounded-md border border-white/10 bg-black/30 px-2 py-2 text-xs text-white focus:border-orange-400/60 focus:outline-none">
            <button type="button" data-episode-bulk class="rounded-md bg-white/10 px-3 py-2 text-xs font-semibold text-white hover:bg-white/20">rows at once</button>
        </div>
        <p class="text-xs text-slate-500">Empty rows are ignored. Episode numbers must be different from each other.</p>

        <input type="hidden" name="is_completed" value="0">
        <label class="flex cursor-pointer items-center gap-2 rounded-md border border-sky-400/30 bg-sky-500/10 px-3 py-2 text-sm font-semibold text-sky-200">
            <input type="checkbox" name="is_completed" value="1" @checked(old('is_completed', $movie?->is_completed ?? false)) class="h-4 w-4 accent-sky-500">
            <i class="fa-solid fa-circle-check"></i> Completed (all episodes added)
        </label>
    </div>
</div>

<div data-movie-only class="{{ $hasEpisodes ? 'hidden' : '' }}">
    {{-- Cloudflare R2 Ad-Free Direct MP4 Player --}}
    <div class="mt-6 space-y-3 rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-4">
        <label for="stream_url" class="block text-xs font-bold text-emerald-300">
            <i class="fa-solid fa-cloud-bolt mr-1"></i> Cloudflare R2 Direct Video Link (Ad-Free MP4 Player)
        </label>
        <input id="stream_url"
               type="url"
               name="stream_url"
               maxlength="500"
               value="{{ old('stream_url', $movie?->stream_url) }}"
               placeholder="https://pub-xxxxxxxx.r2.dev/movies/movie-720p.mp4"
               class="w-full rounded-md border border-emerald-500/30 bg-black/40 px-3 py-2.5 text-sm text-white focus:border-emerald-400 focus:outline-none">
        <p class="text-xs text-emerald-200/80">
            <code>auracinema-videos</code> bucket එකේ public <code>.mp4</code> link එක මෙතනට දාන්න. Ads නැතුව සිංහල Subtitle එක්කම play වේ.
        </p>
        @error('stream_url') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
    </div>

    <div data-stream-field class="mt-6">
        <label for="embed_url" class="mb-1.5 block text-xs font-semibold text-slate-300"><i class="fa-solid fa-play text-orange-400"></i> Watch now (Streamtape, YouTube, Vimeo, Bunny Stream or Cloudflare Stream)</label>
        <input id="embed_url" type="text" name="embed_url" maxlength="800" value="{{ old('embed_url', $movie?->embed_url) }}" placeholder="Paste the player link or the whole iframe code"
            class="w-full rounded-md border border-white/10 bg-black/30 px-3 py-2.5 text-sm text-white focus:border-orange-400/60 focus:outline-none">
        <p class="mt-1 text-xs text-slate-500">The player loads when a visitor clicks "Watch now".</p>
    </div>

    <div class="mt-6 space-y-4 rounded-lg border border-white/10 bg-white/5 p-4">
        <h3 class="text-sm font-bold text-orange-400">Download Links (R2 / Streamtape)</h3>

        <div>
            <label for="download_480p" class="mb-1 block text-xs font-semibold">480p Download Link</label>
            <input type="url" name="download_480p" id="download_480p" value="{{ old('download_480p', $movie->download_480p ?? '') }}" class="w-full rounded-md border border-white/10 bg-zinc-900 px-3 py-2 text-sm text-white focus:border-orange-500 focus:outline-none" placeholder="https://pub-xxxx.r2.dev/... or https://streamtape.com/v/...">
            @error('download_480p') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
        </div>

        <div>
            <label for="download_720p" class="mb-1 block text-xs font-semibold">720p Download Link</label>
            <input type="url" name="download_720p" id="download_720p" value="{{ old('download_720p', $movie->download_720p ?? '') }}" class="w-full rounded-md border border-white/10 bg-zinc-900 px-3 py-2 text-sm text-white focus:border-orange-500 focus:outline-none" placeholder="https://pub-xxxx.r2.dev/... or https://streamtape.com/v/...">
            @error('download_720p') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
        </div>

        <div>
            <label for="download_1080p" class="mb-1 block text-xs font-semibold">1080p Download Link</label>
            <input type="url" name="download_1080p" id="download_1080p" value="{{ old('download_1080p', $movie->download_1080p ?? '') }}" class="w-full rounded-md border border-white/10 bg-zinc-900 px-3 py-2 text-sm text-white focus:border-orange-500 focus:outline-none" placeholder="https://pub-xxxx.r2.dev/... or https://streamtape.com/v/...">
            @error('download_1080p') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
        </div>

        <div>
            <label for="telegram_url" class="mb-1 block text-xs font-semibold">Telegram Download Link</label>
            <input type="url" name="telegram_url" id="telegram_url" value="{{ old('telegram_url', $movie->telegram_url ?? '') }}" class="w-full rounded-md border border-white/10 bg-zinc-900 px-3 py-2 text-sm text-white focus:border-orange-500 focus:outline-none" placeholder="https://t.me/auracinemachannel/...">
            @error('telegram_url') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
        </div>
    </div>

    <div class="mt-6 space-y-4 rounded-lg border border-white/10 bg-white/5 p-4">
        <h3 class="text-sm font-bold text-orange-400">
            <i class="fa-solid fa-closed-captioning mr-1"></i> Sinhala Subtitle (Player &amp; Download)
        </h3>

        <div>
            <label for="subtitle_file" class="mb-1 block text-xs font-semibold text-emerald-300">
                Upload .srt or .vtt Subtitle File (Auto-converts .srt &rarr; .vtt &amp; uploads to R2)
            </label>
            <input type="file" name="subtitle_file" id="subtitle_file" accept=".srt,.vtt,text/vtt,text/plain" class="w-full rounded-md border border-emerald-500/30 bg-black/30 p-2 text-xs text-slate-300">
            <p class="mt-1 text-[11px] text-slate-400">මෙතනින් .srt file එකක් upload කළොත්, ඒක auto .vtt බවට convert වෙලා R2 player එකට සම්බන්ධ වේ.</p>
            @error('subtitle_file') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
        </div>

        <div>
            <label for="subtitle_url" class="mb-1 block text-xs font-semibold">Or Paste Subtitle Link (.vtt / .srt / Google Drive)</label>
            <input type="url" name="subtitle_url" id="subtitle_url" value="{{ old('subtitle_url', $movie->subtitle_url ?? '') }}" class="w-full rounded-md border border-white/10 bg-zinc-900 px-3 py-2 text-sm text-white focus:border-orange-500 focus:outline-none" placeholder="https://pub-xxxx.r2.dev/subtitles/movie-si.vtt">
            @error('subtitle_url') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const hasEpisodes = document.getElementById('has_episodes');
        const episodesUi = document.getElementById('episodes_ui');
        const movieOnlyUi = document.querySelector('[data-movie-only]');

        function toggleMode() {
            if (hasEpisodes.checked) {
                episodesUi.classList.remove('hidden');
                movieOnlyUi.classList.add('hidden');
            } else {
                episodesUi.classList.add('hidden');
                movieOnlyUi.classList.remove('hidden');
            }
        }

        hasEpisodes.addEventListener('change', toggleMode);
    });
</script>