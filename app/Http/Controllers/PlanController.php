<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\DownloadQuota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/** The Free vs Premium page (website) and the same facts as JSON (mobile app). */
class PlanController extends Controller
{
    public function __construct(private readonly DownloadQuota $quota) {}

    private function plans(): array
    {
        $free = config('auracinema.plans.free');
        $premium = config('auracinema.plans.premium');

        $monthlyPrice = (int) $premium['price_monthly_lkr'];
        $yearlyPrice = (int) $premium['price_yearly_lkr'];

        if (Schema::hasTable('plans')) {
            $dbMonthly = Plan::where('slug', 'monthly')->where('is_active', true)->first();
            $dbAnnual = Plan::where('slug', 'annual')->where('is_active', true)->first();

            if ($dbMonthly) {
                $monthlyPrice = (int) round((float) $dbMonthly->price);
            }
            if ($dbAnnual) {
                $yearlyPrice = (int) round((float) $dbAnnual->price);
            }
        }

        return [
            'free' => [
                'name' => $free['name'],
                'price_lkr' => 0,
                'download_limit' => (int) $free['download_limit'],
                'download_period' => $free['download_period'],
            ],
            'premium' => [
                'name' => $premium['name'],
                'price_monthly_lkr' => $monthlyPrice,
                'price_yearly_lkr' => $yearlyPrice,
                'download_limit' => null, // unlimited
            ],
        ];
    }

    private function whatsappUrl(?string $email, string $plan): string
    {
        $text = 'Hi AuraCinema, I want the Premium '.$plan.' plan.'.($email ? ' My account e-mail: '.$email : '');

        return 'https://wa.me/'.preg_replace('/\D/', '', (string) config('auracinema.whatsapp_number')).'?text='.rawurlencode($text);
    }

    /** Website: GET /plans */
    public function index(Request $request)
    {
        $user = $request->user();

        return view('plans.index', [
            'plans' => $this->plans(),
            'user' => $user,
            'summary' => $user ? $this->quota->summary($user) : null,
            'whatsappMonthly' => $this->whatsappUrl($user?->email, 'monthly'),
            'whatsappYearly' => $this->whatsappUrl($user?->email, 'yearly'),
        ]);
    }

    /** App: GET /api/v1/user/plan */
    public function show(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'plan' => $user->planKey(),
            'is_premium' => $user->isPremium(),
            'premium_until' => $user->isPremium() ? $user->premium_until->toIso8601String() : null,
            'downloads' => $this->quota->summary($user),
            'plans' => $this->plans(),
            'upgrade_url' => $this->whatsappUrl($user->email, 'monthly'),
        ]);
    }
}