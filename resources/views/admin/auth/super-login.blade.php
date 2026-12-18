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
        <div role="alert" class="mb-4 p-3 rounded-xl bg-red-950/80 border border-red-400/50 text-red-100 text-sm font-medium">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('super-admin.login.submit') }}" class="space-y-4">
        @csrf
        <div>
            <label for="super-email" class="block text-xs font-semibold text-[#F4D77B] uppercase tracking-wider mb-1.5">Super Admin Email</label>
            <input id="super-email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                placeholder="Enter super admin email"
                class="lp-royal-dark-input">
        </div>
        <div>
            <label for="super-password" class="block text-xs font-semibold text-[#F4D77B] uppercase tracking-wider mb-1.5">Master Password</label>
            <div class="relative">
                <input id="super-password" type="password" name="password" required autocomplete="current-password"
                    placeholder="Enter master password"
                    class="lp-royal-dark-input pr-16">
                <button type="button" id="toggle-super-password"
                    aria-label="Show password"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 px-2.5 py-1 rounded-lg text-xs font-semibold text-[#F4D77B] hover:bg-white/10 transition">
                    Show
                </button>
            </div>
        </div>
        <label for="super-remember" class="flex items-center gap-2 text-sm text-white/80 cursor-pointer">
            <input id="super-remember" type="checkbox" name="remember" class="rounded bg-black/50 border-[#D4AF37]/40 text-[#D4AF37]"> Keep Master session
        </label>
        <button type="submit" class="w-full lp-btn-royal-gold py-3 font-extrabold text-sm">Access Master Console</button>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pwdInput = document.getElementById('super-password');
    const toggleBtn = document.getElementById('toggle-super-password');
    if (pwdInput && toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            const reveal = pwdInput.type === 'password';
            pwdInput.type = reveal ? 'text' : 'password';
            toggleBtn.textContent = reveal ? 'Hide' : 'Show';
            toggleBtn.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
        });
    }
});
</script>
</body>
</html>
