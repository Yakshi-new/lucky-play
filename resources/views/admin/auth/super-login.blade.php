<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Master Portal — LuckyPlay</title>
    <link rel="stylesheet" href="{{ asset('css/luckyplay.css') }}">
</head>
<body class="lp-royal-hero min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md rounded-3xl bg-[#191316]/95 border border-[#D4AF37]/50 p-8 shadow-2xl">
    <div class="flex items-center gap-3 mb-6">
        <img src="{{ asset('images/luckyplay_logo.png') }}" alt="LuckyPlay" class="w-12 h-12 rounded-2xl border-2 border-[#D4AF37] object-cover">
        <div>
            <span class="inline-block px-2 py-0.5 rounded bg-[#D4AF37]/20 text-[#F4D77B] text-[10px] font-extrabold uppercase tracking-wider mb-1">Owner Master Access</span>
            <h1 class="text-xl font-bold text-white">Super Admin Sign In</h1>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-4 p-3 rounded-xl bg-rose-500/15 border border-rose-400/40 text-rose-200 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('super-admin.login.submit') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-[#F4D77B] uppercase tracking-wider mb-1.5">Super Admin Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="w-full px-3.5 py-2.5 rounded-xl bg-black/50 border border-[#D4AF37]/35 text-white focus:outline-none focus:border-[#F4D77B]">
        </div>
        <div>
            <label class="block text-xs font-semibold text-[#F4D77B] uppercase tracking-wider mb-1.5">Master Password</label>
            <input type="password" name="password" required autocomplete="current-password"
                class="w-full px-3.5 py-2.5 rounded-xl bg-black/50 border border-[#D4AF37]/35 text-white focus:outline-none focus:border-[#F4D77B]">
        </div>
        <label class="flex items-center gap-2 text-sm text-white/75">
            <input type="checkbox" name="remember" class="rounded bg-black/50 border-[#D4AF37]/40"> Keep Master session
        </label>
        <button type="submit" class="w-full lp-btn-royal-gold py-3 font-extrabold text-sm">Access Master Console</button>
    </form>
</div>
</body>
</html>
