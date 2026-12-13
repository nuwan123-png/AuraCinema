<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SubscriptionPaymentController extends Controller
{
    // 1. User "Buy Now" click කළාම pending payment එක හදලා gateway checkout එකට යවනවා
    public function checkout(Request $request, Plan $plan)
    {
        abort_unless($plan->is_active, 404);

        $user = $request->user();

        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'gateway' => config('services.payhere.mode', 'payhere'),
            'amount' => $plan->price,
            'currency' => 'LKR',
            'status' => 'pending',
            'gateway_reference' => 'ORD-' . strtoupper(Str::random(10)),
        ]);

        // PayHere Checkout Parameters (Merchant ID & Secret .env එකෙන් ගන්නවා)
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

    // 2. Payment Gateway එකෙන් එන Server-to-Server Webhook (Notify URL)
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

        // Duplicate webhook ආවොත් දෙපාරක් activate නොවී නවත්වනවා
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

            // දැනටමත් active premium තියෙනවා නම් ඒ දින ගණනට තව දින එකතු කරනවා
            $baseDate = ($user->is_premium && $user->premium_expires_at && $user->premium_expires_at->isFuture())
                ? $user->premium_expires_at
                : now();

            $user->forceFill([
                'is_premium' => true,
                'premium_expires_at' => $baseDate->copy()->addDays($plan->duration_days),
            ])->save();
        } else {
            $payment->update([
                'status' => 'failed',
                'meta' => $request->all(),
            ]);
        }

        return response('OK', 200);
    }
}