<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Plan;
use Illuminate\Http\Request;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SubscriptionPaymentController extends Controller
{
    // 1. User "Pay Monthly / Pay Annual" click කළාම Bank Details & Upload Page එක පෙන්වනවා
    public function checkout(Request $request, Plan $plan)
    {
        abort_unless($plan->is_active, 404);

        $orderRef = 'ORD-' . strtoupper(Str::random(8));

        return view('payments.manual-checkout', [
            'plan' => $plan,
            'orderRef' => $orderRef,
            'bank' => config('services.bank_transfer'),
        ]);
    }

    // 2. User Receipt Screenshot එක Upload කළාම Pending Payment එක Save කරලා Admin ට Alert යවනවා
    public function submitReceipt(Request $request, Plan $plan)
    {
        abort_unless($plan->is_active, 404);

        $data = $request->validate([
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'], // Max 5MB
            'order_ref' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-]+$/'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();

        // One open request per plan: stops double clicks and duplicate receipts.
        $alreadyPending = Payment::where('user_id', $user->id)
            ->where('plan_id', $plan->id)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyPending) {
            return redirect()->route('plans', ['payment' => 'submitted']);
        }

        $file = $request->file('receipt');
        // The extension comes from the real file content, never from the name the browser sent.
        $filename = 'receipts/' . date('Y-m') . '/' . $user->id . '_' . time() . '_' . Str::random(6) . '.' . $file->extension();

        // R2 disk තියෙනවා නම් R2 එකේ save කරනවා, නැත්නම් local storage එකේ save කරනවා
        $disk = filled(config('filesystems.disks.r2.bucket')) ? 'r2' : 'local';
        Storage::disk($disk)->put($filename, file_get_contents($file->getRealPath()));

        $orderRef = filled($data['order_ref'] ?? null)
            ? trim($data['order_ref'])
            : 'ORD-' . strtoupper(Str::random(8));

        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'bank_transfer',
            'amount_cents' => (int) $plan->price_cents,
            'currency' => 'LKR',
            'status' => 'pending',
            'gateway_reference' => $orderRef,
            'meta' => [
                'receipt_path' => $filename,
                'receipt_disk' => $disk,
                'note' => trim(strip_tags((string) ($data['note'] ?? ''))),
                'submitted_at' => now()->toIso8601String(),
            ],
        ]);

        $this->notifyAdmin($payment);

        return redirect()->route('plans', ['payment' => 'submitted']);
    }

    // 3. Admin Panel: Pending & Recent Payments List එක පෙන්වනවා
    public function adminIndex()
    {
        $pendingPayments = Payment::with(['user', 'plan'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        $recentPayments = Payment::with(['user', 'plan'])
            ->whereIn('status', ['paid', 'failed'])
            ->latest()
            ->take(25)
            ->get();

        return view('admin.payments', [
            'pendingPayments' => $pendingPayments,
            'recentPayments' => $recentPayments,
        ]);
    }

    // 4. Admin ට විතරක් Receipt Image එක පෙන්වන Secure Route එක
    public function receiptImage(Payment $payment)
    {
        $path = $payment->meta['receipt_path'] ?? null;
        $disk = $payment->meta['receipt_disk'] ?? 'local';

        abort_if(! $path || ! Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path);
    }

    // 5. Admin "Approve" Click කළාම User ගේ Account එක Auto Premium කරනවා
    public function approve(Payment $payment)
    {
        // Locked inside a transaction: a double click (or two admins) can never grant the days twice.
        $result = DB::transaction(function () use ($payment) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if (! $locked || $locked->status === 'paid') {
                return null;
            }

            $locked->load(['user', 'plan']);

            $meta = is_array($locked->meta) ? $locked->meta : [];
            $meta['approved_at'] = now()->toIso8601String();
            $meta['show_congrats'] = true;

            $locked->update([
                'status' => 'paid',
                'transaction_id' => $locked->transaction_id ?: 'BANK-' . $locked->id . '-' . time(),
                'paid_at' => now(),
                'meta' => $meta,
            ]);

            $user = $locked->user;
            $plan = $locked->plan;

            if ($user && $plan) {
                $currentExpiry = $user->premium_until ?? $user->premium_expires_at;
                $baseDate = ($currentExpiry && $currentExpiry->isFuture())
                    ? $currentExpiry
                    : now();

                $newExpiry = $baseDate->copy()->addDays($plan->duration_days);

                $updates = [];
                if (Schema::hasColumn('users', 'premium_until')) {
                    $updates['premium_until'] = $newExpiry;
                }
                if (Schema::hasColumn('users', 'is_premium')) {
                    $updates['is_premium'] = true;
                }
                if (Schema::hasColumn('users', 'premium_expires_at')) {
                    $updates['premium_expires_at'] = $newExpiry;
                }

                $user->forceFill($updates)->save();
            }

            return [$user, $plan];
        });

        if ($result === null) {
            return back()->with('status', 'මෙම payment එක දැනටමත් approve කර ඇත.');
        }

        [$user, $plan] = $result;

        return back()->with('status', "{$user?->name} ({$user?->email}) ගේ account එකට {$plan?->name} සාර්ථකව activate කළා!");
    }

    // 6. Admin "Reject" Click කළාම Payment එක Reject කරනවා
    public function reject(Payment $payment)
    {
        if ($payment->status === 'pending') {
            $meta = is_array($payment->meta) ? $payment->meta : [];
            $meta['rejected_at'] = now()->toIso8601String();

            $payment->update([
                'status' => 'failed',
                'meta' => $meta,
            ]);
        }

        return back()->with('status', 'Payment request එක reject කරන ලදී.');
    }

    // Optional: Telegram Bot Token දාලා තියෙනවා නම් Admin ගේ Phone එකට Instant Message එකක් යවනවා
    private function notifyAdmin(Payment $payment): void
    {
        $token = (string) config('services.telegram_alert.bot_token');
        $chatId = (string) config('services.telegram_alert.chat_id');

        if ($token === '' || $chatId === '') {
            return;
        }

        try {
            $payment->loadMissing(['user', 'plan']);
            $note = $payment->meta['note'] ?? '';

            // HTML mode with every user supplied value escaped, so names or notes can never break the message.
            $text = "💰 <b>New AuraCinema Premium Payment!</b>\n\n"
                . "👤 <b>User:</b> " . e($payment->user->name) . " (" . e($payment->user->email) . ")\n"
                . "👑 <b>Plan:</b> " . e($payment->plan->name) . " — " . e(Money::format((int) $payment->amount_cents, (string) $payment->currency)) . "\n"
                . "🔖 <b>Ref:</b> <code>" . e($payment->gateway_reference) . "</code>\n"
                . ($note !== '' ? "📝 <b>Note:</b> " . e($note) . "\n" : '')
                . "\n👉 Approve here: " . route('admin.payments');

            Http::timeout(4)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
            ]);
        } catch (\Throwable $e) {
            // Telegram error එකක් ආවත් user submission එක නවත්වන්නේ නෑ
        }
    }
}