@extends('layouts.app')

@section('title', 'Complete Payment - ' . $plan->name)

@section('content')
    <div class="mx-auto max-w-xl">
        <a href="{{ route('plans') }}" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-white">
            <i class="fa-solid fa-arrow-left"></i> Back to Plans
        </a>

        <div class="rounded-2xl border border-white/10 bg-white/5 p-6 shadow-xl">
            <div class="flex items-center justify-between border-b border-white/10 pb-4">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-amber-300">Selected Plan</span>
                    <h1 class="text-xl font-extrabold text-white">{{ $plan->name }} ({{ $plan->duration_days }} Days)</h1>
                </div>
                <div class="text-right">
                    <span class="text-xs text-slate-400">Amount to Pay</span>
                    <p class="text-2xl font-extrabold text-emerald-400">Rs. {{ number_format($plan->price, 2) }}</p>
                </div>
            </div>

            {{-- Step 1: Bank Account Details --}}
            <div class="mt-5">
                <h2 class="mb-2 text-sm font-bold text-white">
                    <span class="mr-1.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-purple-500 text-xs">1</span>
                    පහත බැංකු ගිණුමට ගෙවීම සිදු කරන්න (Bank Transfer / QR)
                </h2>

                <div class="space-y-2 rounded-xl border border-amber-400/30 bg-amber-400/5 p-4 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Bank Name:</span>
                        <span class="font-bold text-white">{{ $bank['bank_name'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Account Name:</span>
                        <span class="font-bold text-white">{{ $bank['account_name'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Account Number:</span>
                        <span class="font-mono text-base font-extrabold text-amber-300">{{ $bank['account_number'] }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Branch:</span>
                        <span class="font-semibold text-white">{{ $bank['branch'] }}</span>
                    </div>
                    <div class="flex justify-between border-t border-white/10 pt-2">
                        <span class="text-slate-400">Reference Code:</span>
                        <span class="font-mono font-bold text-purple-300">{{ $orderRef }}</span>
                    </div>
                </div>

                @if(!empty($bank['qr_image_url']))
                    <div class="mt-4 text-center">
                        <p class="mb-2 text-xs text-slate-400">හෝ ඕනෑම Bank App / FriMi / Genie / eZ Cash එකකින් LankaQR Scan කරන්න:</p>
                        <img src="{{ $bank['qr_image_url'] }}" alt="LankaQR" class="mx-auto h-44 w-44 rounded-xl border border-white/15 bg-white p-2 object-contain">
                    </div>
                @endif
            </div>

            {{-- Step 2: Upload Receipt Form --}}
            <form method="POST" action="{{ route('plans.submit-receipt', $plan->slug) }}" enctype="multipart/form-data" class="mt-6 border-t border-white/10 pt-5">
                @csrf
                <input type="hidden" name="order_ref" value="{{ $orderRef }}">

                <h2 class="mb-3 text-sm font-bold text-white">
                    <span class="mr-1.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-purple-500 text-xs">2</span>
                    ගෙවූ Receipt / Screenshot එක Upload කරන්න
                </h2>

                <div class="space-y-4">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-300">Payment Receipt Screenshot (JPG / PNG) *</label>
                        <input type="file" name="receipt" accept="image/*" required
                            class="w-full rounded-xl border border-white/15 bg-black/30 p-2.5 text-xs text-slate-200 file:mr-3 file:rounded-lg file:border-0 file:bg-purple-600 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white hover:file:bg-purple-500">
                        @error('receipt')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-300">ඔබගේ නම හෝ Transaction ID (Optional)</label>
                        <input type="text" name="note" value="{{ old('note') }}" placeholder="උදා: Nuwan / Bank transfer ref"
                            class="w-full rounded-xl border border-white/15 bg-black/30 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-purple-400 focus:outline-none">
                    </div>

                    <button type="submit" class="btn-aura w-full cursor-pointer py-3 text-center text-sm font-bold">
                        <i class="fa-solid fa-paper-plane mr-1.5"></i> Submit Payment Receipt
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection