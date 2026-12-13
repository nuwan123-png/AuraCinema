@extends('layouts.app')

@section('title', 'Terms, Privacy & Refund Policy - AuraCinema')
@section('description', 'AuraCinema Terms of Service, Privacy Policy, Return & Refund Policy, and Contact Information.')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="text-center">
            <h1 class="text-2xl font-extrabold text-white">AuraCinema Policies &amp; Legal Information</h1>
            <p class="mt-1 text-xs text-slate-400">Last updated: {{ date('F Y') }}</p>

            <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs font-semibold">
                <a href="#terms" class="rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 hover:border-purple-400">Terms of Service</a>
                <a href="#privacy" class="rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 hover:border-purple-400">Privacy Policy</a>
                <a href="#refund" class="rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 hover:border-purple-400">Return &amp; Refund Policy</a>
                <a href="#contact" class="rounded-full border border-white/10 bg-white/5 px-3.5 py-1.5 hover:border-purple-400">Contact Us</a>
            </div>
        </div>

        {{-- Terms of Service --}}
        <section id="terms" class="rounded-2xl border border-white/10 bg-white/5 p-6 text-sm leading-relaxed text-slate-300">
            <h2 class="mb-2 text-lg font-extrabold text-white">1. Terms of Service</h2>
            <p>Welcome to <strong>AuraCinema</strong> (<code>auracinema.duckdns.org</code>). By creating an account or purchasing a digital membership plan, you agree to use our platform strictly for personal, non-commercial entertainment and media discovery purposes.</p>
            <ul class="mt-3 list-disc space-y-1.5 pl-5">
                <li>Users are responsible for maintaining the confidentiality of their account login credentials.</li>
                <li>Premium membership benefits apply only to the subscribed user account and may not be shared or resold.</li>
                <li>We reserve the right to update features, pricing, or suspend accounts that violate platform guidelines or abuse server resources.</li>
            </ul>
        </section>

        {{-- Privacy Policy --}}
        <section id="privacy" class="rounded-2xl border border-white/10 bg-white/5 p-6 text-sm leading-relaxed text-slate-300">
            <h2 class="mb-2 text-lg font-extrabold text-white">2. Privacy Policy</h2>
            <p>Your privacy is important to us. We collect only the minimum information required to operate your AuraCinema account and process membership subscriptions:</p>
            <ul class="mt-3 list-disc space-y-1.5 pl-5">
                <li><strong>Account Data:</strong> Name, email address, watchlist preferences, and watch history.</li>
                <li><strong>Payment Security:</strong> All online payments are securely processed through <strong>PayHere</strong> (Central Bank approved payment gateway). AuraCinema never stores your credit/debit card numbers or banking credentials on our servers.</li>
                <li>We do not sell, rent, or trade your personal information to third parties.</li>
            </ul>
        </section>

        {{-- Return & Refund Policy --}}
        <section id="refund" class="rounded-2xl border border-white/10 bg-white/5 p-6 text-sm leading-relaxed text-slate-300">
            <h2 class="mb-2 text-lg font-extrabold text-white">3. Return &amp; Refund Policy</h2>
            <p>AuraCinema provides instant digital membership subscriptions (Monthly LKR 250 / Annual LKR 500) with immediate digital activation and no physical shipping.</p>
            <ul class="mt-3 list-disc space-y-1.5 pl-5">
                <li><strong>Instant Delivery:</strong> Premium membership benefits are activated automatically upon successful payment confirmation.</li>
                <li><strong>Refund Eligibility:</strong> Because digital access is granted immediately, completed subscription periods are generally non-refundable. However, if you were charged in error, experienced a duplicate payment, or your membership failed to activate due to a technical issue, you may request a full refund within <strong>7 days</strong> of the transaction.</li>
                <li>Approved refunds are processed back to the original payment method within 5–7 business days.</li>
            </ul>
        </section>

        {{-- Contact Us --}}
        <section id="contact" class="rounded-2xl border border-white/10 bg-white/5 p-6 text-sm leading-relaxed text-slate-300">
            <h2 class="mb-2 text-lg font-extrabold text-white">4. Contact Us</h2>
            <p>For billing inquiries, technical support, or refund requests, please reach out to us:</p>
            <ul class="mt-3 space-y-1.5">
                <li><strong>Business Name:</strong> AuraCinema</li>
                <li><strong>Email:</strong> <a href="mailto:oshadakumara142@gmail.com" class="text-purple-400 hover:underline">oshadakumara142@gmail.com</a></li>
                <li><strong>Phone / WhatsApp:</strong> +94 78 840 2670</li>
                <li><strong>Address:</strong> Fonseka Mawatha, Haldaduwana, Dankotuwa 61130, Sri Lanka</li>
            </ul>
        </section>
    </div>
@endsection