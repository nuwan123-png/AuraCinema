@extends('layouts.app')

@section('title', 'Download limit reached')
@section('robots', 'noindex,nofollow')

@section('content')
    <div class="mx-auto max-w-md py-10 text-center">
        <div class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-amber-400/15 text-2xl text-amber-300"><i class="fa-solid fa-crown"></i></div>
        <h1 class="text-xl font-extrabold">Free download limit reached</h1>
        <p class="mt-2 text-sm text-slate-300">
            Free accounts can download <b>{{ $summary['limit'] }}</b> movies{{ $summary['period'] === 'month' ? ' per month' : '' }}.
            You have used {{ $summary['used'] }} of {{ $summary['limit'] }}.
            @if($summary['resets_at'])
                Your downloads reset on <b>{{ \Illuminate\Support\Carbon::parse($summary['resets_at'])->format('d M Y') }}</b>.
            @endif
        </p>
        <p class="mt-3 text-sm text-slate-300">Go <b>Premium</b> for unlimited downloads &mdash; or keep watching online for free.</p>

        <div class="mt-6 grid gap-2">
            <a href="{{ route('plans') }}" class="btn-aura block w-full text-center">See Premium plan</a>
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn-ghost block w-full text-center"><i class="fa-brands fa-whatsapp mr-1"></i> Upgrade on WhatsApp</a>
            <a href="{{ route('movies.show', $movie) }}" class="mt-1 text-xs text-slate-400 underline">Back to {{ $movie->title }}</a>
        </div>
    </div>
@endsection
