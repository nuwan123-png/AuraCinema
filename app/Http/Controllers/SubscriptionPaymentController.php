<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SubscriptionPaymentController extends Controller
{
    public function checkout(Request $request, Plan $plan)
    {
        abort_unless($plan->is_active, 404);

        $user = $request->user();

        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => 'payhere',
            'amount' => $plan->price,
            'currency' => 'LKR',
            'status' => 'pending',
            'gateway_reference' => 'ORD-' . strtoupper(Str::random(10)),
        ]);

        $merchantId = (string) config('services.payhere.merchant_id');
        $merchantSecret = (string) config('services.payhere.merchant_secret');
        $amountFormatted = number_format((float) $payment->amount, 2, '.', '');
        $currency = $payment->currency;

        $hash = strtoupper(
            md5(
                $merchantId .
                $payment->gateway_reference .
                $amountFormatted .
                $currency .
                strtoupper(md5($merchantSecret))
            )
        );

        $checkoutUrl = config('services.payhere.sandbox', true)
            ? 'https://sandbox.payhere.lk/pay/checkout'
            : 'https://www.payhere.lk/pay/checkout';

        return view('payments.payhere-redirect', [
            'checkoutUrl' => $checkoutUrl,
            'payload' => [
                'merchant_id' => $merchantId,
                'return_url' => route('plans', ['payment' => 'success']),
                'cancel_url' => route('plans', ['payment' => 'cancelled']),
                'notify_url' => route('payments.payhere.notify'),
                'order_id' => $payment->gateway_reference,
                'items' => $plan->name,
                'currency' => $currency,
                'amount' => $amountFormatted,
                'first_name' => $user->name,
                'last_name' => 'User',
                'email' => $user->email,
                'phone' => '0770000000',
                'address' => 'Colombo',
                'city' => 'Colombo',
                'country' => 'Sri Lanka',
                'hash' => $hash,
            ],
        ]);
    }

    public function notify(Request $request)
    {
        $merchantId = (string) $request->input('merchant_id');
        $orderId = (string) $request->input('order_id');
        $payhereAmount = (string) $request->input('payhere_amount');
        $payhereCurrency = (string) $request->input('payhere_currency');
        $statusCode = (string) $request->input('status_code');
        $md5sig = (string) $request->input('md5sig');

        $merchantSecret = (string) config('services.payhere.merchant_secret');

        $localMd5sig = strtoupper(
            md5(
                $merchantId .
                $orderId .
                $payhereAmount .
                $payhereCurrency .
                $statusCode .
                strtoupper(md5($merchantSecret))
            )
        );

        if (! hash_equals($localMd5sig, strtoupper($md5sig))) {
            return response('Invalid signature', 400);
        }

        $payment = Payment::with(['user', 'plan'])
            ->where('gateway_reference', $orderId)
            ->first();

        if (! $payment) {
            return response('Order not found', 404);
        }

        if ($payment->status === 'paid') {
            return response('Already processed', 200);
        }

        if ($statusCode === '2') {
            $payment->update([
                'status' => 'paid',
                'transaction_id' => (string) $request->input('payment_id'),
                'paid_at' => now(),
                'meta' => $request->all(),
            ]);

            $user = $payment->user;
            $plan = $payment->plan;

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
        } else {
            $payment->update([
                'status' => 'failed',
                'meta' => $request->all(),
            ]);
        }

        return response('OK', 200);
    }
}