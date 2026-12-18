<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Age verification for LuckyPlay">
    <title>Age Verification — LuckyPlay</title>
    @php
        $cssVersion = @filemtime(public_path('css/luckyplay.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/luckyplay.css') }}?v={{ $cssVersion }}">
</head>
<body class="lp-royal-body font-sans min-h-screen flex items-center justify-center px-4 py-10 antialiased">
    <main class="w-full max-w-lg">
        <div class="text-center mb-8">
            <div class="relative inline-block mb-4">
                <img src="/images/luckyplay_logo.png" alt="LuckyPlay" width="60" height="60" class="w-15 h-15 rounded-2xl mx-auto border-2 border-[#D4AF37] shadow-md">
            </div>
            <p class="text-xs font-bold uppercase tracking-wider text-[#C8102E]">18+ Entry Check</p>
            <h1 class="mt-2 text-3xl font-extrabold text-[#191316]">Are you 18 or older?</h1>
        </div>

        @if (!empty($denied))
            <section class="lp-royal-card border-[#C8102E]/40 p-6 text-center">
                <h2 class="text-lg font-bold text-[#8B0000]">Entry is not available</h2>
                <p class="mt-2 text-sm leading-6 text-[#77717A]">You must be at least 18 years old to enter LuckyPlay.</p>
            </section>
        @else
            <section class="lp-royal-hero rounded-3xl p-6 sm:p-8 text-white border border-[#D4AF37]/45">
                <p class="text-sm leading-6 text-white/90">Please confirm your age before entering. LuckyPlay is a free-to-play virtual coin entertainment site with zero real-money gambling.</p>
                <form method="POST" action="{{ route('age-verification.store') }}" class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <button type="submit" name="age_confirmed" value="yes" class="lp-btn-royal-gold px-4 py-3 text-sm font-bold">I am 18 or older</button>
                    <button type="submit" name="age_confirmed" value="no" class="lp-btn-royal-outline px-4 py-3 text-sm">I am under 18</button>
                </form>
            </section>
        @endif
    </main>
</body>
</html>
