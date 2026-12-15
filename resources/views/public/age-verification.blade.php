<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Age verification for LuckyPlay">
    <title>Age Verification — LuckyPlay</title>
    <link rel="stylesheet" href="{{ asset('css/luckyplay.css') }}">
</head>
<body class="lp-body min-h-screen flex items-center justify-center px-4 py-10">
    <main class="w-full max-w-lg">
        <div class="text-center mb-8">
            <img src="/images/luckyplay_logo.png" alt="LuckyPlay" class="w-14 h-14 rounded-2xl mx-auto mb-4 border border-obsidian-border">
            <p class="text-xs font-bold uppercase tracking-wider text-gold-400">Entry Check</p>
            <h1 class="mt-2 text-3xl font-extrabold text-lucky-text">Are you 18 or older?</h1>
        </div>

        @if (!empty($denied))
            <section class="rounded-2xl border border-lucky-red/40 bg-obsidian-850 p-6 text-center">
                <h2 class="text-lg font-bold text-lucky-red">Entry is not available</h2>
                <p class="mt-2 text-sm leading-6 text-lucky-secondary">You must be at least 18 years old to enter LuckyPlay.</p>
            </section>
        @else
            <section class="lp-card-elevated p-6 sm:p-8">
                <p class="text-sm leading-6 text-lucky-secondary">Please confirm your age before entering. LuckyPlay is a free-to-play virtual coin entertainment site.</p>
                <form method="POST" action="{{ route('age-verification.store') }}" class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @csrf
                    <button type="submit" name="age_confirmed" value="yes" class="lp-btn-gold px-4 py-3 text-sm">I am 18 or older</button>
                    <button type="submit" name="age_confirmed" value="no" class="lp-btn-ghost px-4 py-3 text-sm">I am under 18</button>
                </form>
            </section>
        @endif
    </main>
</body>
</html>
