<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Plan;
use Illuminate\Http\Request;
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
            'receipt' => ['required', 'image', 'max:5120'], // Max 5MB
            'order_ref' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $file = $request->file('receipt');
        $filename = 'receipts/' . date('Y-m') . '/' . $user->id . '_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();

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
            'amount' => $plan->price,
            'currency' => 'LKR',
            'status' => 'pending',
            'gateway_reference' => $orderRef,
            'meta' => [
                'receipt_path' => $filename,
                'receipt_disk' => $disk,
                'note' => trim((string) ($data['note'] ?? '')),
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
        if ($payment->status === 'paid') {
            return back()->with('status', 'මෙම payment එක දැනටමත් approve කර ඇත.');
        }

        $payment->load(['user', 'plan']);

        $meta = is_array($payment->meta) ? $payment->meta : [];
        $meta['approved_at'] = now()->toIso8601String();

        $meta = is_array($payment->meta) ? $payment->meta : [];
        $meta['approved_at'] = now()->toIso8601String();
        $meta['show_congrats'] = true;

        $payment->update([
            'status' => 'paid',
            'transaction_id' => $payment->transaction_id ?: 'BANK-' . $payment->id . '-' . time(),
            'paid_at' => now(),
            'meta' => $meta,
        ]);

        $user = $payment->user;
        $plan = $payment->plan;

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

        return back()->with('status', "{$user->name} ({$user->email}) ගේ account එකට {$plan->name} සාර්ථකව activate කළා!");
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

            $text = "💰 *New AuraCinema Premium Payment!*\n\n"
                . "👤 *User:* {$payment->user->name} ({$payment->user->email})\n"
                . "👑 *Plan:* {$payment->plan->name} — Rs. " . number_format((float) $payment->amount, 2) . "\n"
                . "🔖 *Ref:* `{$payment->gateway_reference}`\n"
                . ($note !== '' ? "📝 *Note:* {$note}\n" : '')
                . "\n👉 Approve here: " . route('admin.payments');

            Http::timeout(4)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'Markdown',
            ]);
        } catch (\Throwable $e) {
            // Telegram error එකක් ආවත් user submission එක නවත්වන්නේ නෑ
        }
    }
}