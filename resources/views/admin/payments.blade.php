@extends('layouts.app')

@section('title', 'Payment Approvals - Admin')

@section('content')
    <div class="mx-auto max-w-5xl space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-white">Premium Payment Approvals</h1>
                <p class="text-xs text-slate-400">Verify bank receipts and activate user Premium accounts in one click.</p>
            </div>
            <a href="{{ route('admin.users') }}" class="btn-ghost text-xs">
                <i class="fa-solid fa-users mr-1"></i> Manage All Users
            </a>
        </div>

        @if(session('status'))
            <div class="rounded-xl border border-emerald-500/35 bg-emerald-500/10 p-4 text-sm text-emerald-300">
                <i class="fa-solid fa-circle-check mr-1.5"></i> {{ session('status') }}
            </div>
        @endif

        {{-- Pending Approvals --}}
        <section>
            <h2 class="mb-3 flex items-center gap-2 text-base font-extrabold text-amber-300">
                <i class="fa-solid fa-clock"></i> Pending Approvals ({{ $pendingPayments->count() }})
            </h2>

            @if($pendingPayments->isEmpty())
                <div class="rounded-2xl border border-white/10 bg-white/5 p-8 text-center text-sm text-slate-400">
                    දැනට approve කිරීමට pending payments නොමැත.
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach($pendingPayments as $payment)
                        <div class="flex flex-col justify-between rounded-2xl border border-amber-400/35 bg-white/5 p-5 shadow-lg">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <h3 class="font-extrabold text-white">{{ $payment->user?->name ?? 'Unknown User' }}</h3>
                                        <p class="text-xs text-slate-400">{{ $payment->user?->email }}</p>
                                    </div>
                                    <span class="rounded-full bg-amber-400/20 px-2.5 py-1 text-xs font-extrabold text-amber-300">
                                        Rs. {{ number_format($payment->amount, 2) }}
                                    </span>
                                </div>

                                <div class="mt-3 space-y-1 rounded-xl bg-black/30 p-3 text-xs text-slate-300">
                                    <p><b>Plan:</b> {{ $payment->plan?->name }} ({{ $payment->plan?->duration_days }} days)</p>
                                    <p><b>Order Ref:</b> <span class="font-mono text-purple-300">{{ $payment->gateway_reference }}</span></p>
                                    @if(!empty($payment->meta['note']))
                                        <p><b>Note:</b> {{ $payment->meta['note'] }}</p>
                                    @endif
                                    <p class="text-slate-400"><b>Submitted:</b> {{ $payment->created_at->diffForHumans() }} ({{ $payment->created_at->format('d M Y, h:i A') }})</p>
                                </div>

                                @if(!empty($payment->meta['receipt_path']))
                                    <div class="mt-3">
                                        <a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" class="group block overflow-hidden rounded-xl border border-white/15 bg-black/40">
                                            <img src="{{ route('admin.payments.receipt', $payment) }}" alt="Payment Receipt" class="h-44 w-full object-contain transition group-hover:scale-105">
                                            <span class="block bg-white/5 py-1.5 text-center text-[11px] font-semibold text-purple-300">
                                                <i class="fa-solid fa-magnifying-glass-plus mr-1"></i> Click to open full receipt
                                            </span>
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <div class="mt-4 flex items-center gap-2 pt-2">
                                <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" class="flex-1">
                                    @csrf
                                    <button type="submit" class="btn-aura w-full cursor-pointer py-2.5 text-center text-xs font-extrabold">
                                        <i class="fa-solid fa-check mr-1"></i> Approve &amp; Activate
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" onsubmit="return confirm('මෙම payment request එක reject කරන්නද?')">
                                    @csrf
                                    <button type="submit" class="rounded-full border border-rose-500/40 bg-rose-500/10 px-4 py-2.5 text-xs font-bold text-rose-300 hover:bg-rose-500/20">
                                        Reject
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Recent History --}}
        <section>
            <h2 class="mb-3 text-base font-extrabold text-white">Recent History</h2>
            <div class="overflow-x-auto rounded-2xl border border-white/10 bg-white/5">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="border-b border-white/10 bg-white/5 text-[11px] uppercase text-slate-400">
                        <tr>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3">Plan</th>
                            <th class="px-4 py-3">Amount</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10">
                        @forelse($recentPayments as $item)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-white">{{ $item->user?->name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $item->user?->email }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $item->plan?->name }}</td>
                                <td class="px-4 py-3 font-semibold">Rs. {{ number_format($item->amount, 2) }}</td>
                                <td class="px-4 py-3">
                                    @if($item->status === 'paid')
                                        <span class="rounded-full bg-emerald-500/20 px-2.5 py-0.5 font-bold text-emerald-300">Approved</span>
                                    @else
                                        <span class="rounded-full bg-rose-500/20 px-2.5 py-0.5 font-bold text-rose-300">Rejected</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-400">{{ $item->updated_at->format('d M Y, h:i A') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-slate-500">No history yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        (function () {
            let currentPending = {{ $pendingPayments->count() }};

            function playAlertSound() {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(880, ctx.currentTime);
                    gain.gain.setValueAtTime(0.15, ctx.currentTime);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.25);
                } catch (e) {}
            }

            setInterval(async () => {
                try {
                    const res = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    const html = await res.text();
                    const match = html.match(/Pending Approvals \((\d+)\)/);
                    if (match) {
                        const latestCount = parseInt(match[1], 10);
                        if (latestCount > currentPending) {
                            playAlertSound();
                            window.location.reload();
                        }
                    }
                } catch (e) {}
            }, 20000); // තත්පර 20කට සැරයක් අලුත් payments check කරනවා
        })();
    </script>
@endsection