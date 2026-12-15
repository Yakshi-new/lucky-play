<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — LuckyPlay</title>
    <link rel="stylesheet" href="{{ asset('css/luckyplay.css') }}">
</head>
<body class="lp-body min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md lp-card-elevated p-8">
    <div class="flex items-center gap-3 mb-6">
        <img src="/images/luckyplay_logo.png" alt="LuckyPlay" class="w-11 h-11 rounded-xl border border-obsidian-border">
        <div>
            <h1 class="text-xl font-bold text-gold-400">LuckyPlay Admin Portal</h1>
            <p class="text-xs text-lucky-muted">Protected RBAC Operations Console</p>
        </div>
    </div>
    @if ($errors->any())
        <div class="mb-4 p-3 rounded-xl bg-lucky-red/15 border border-lucky-red/40 text-lucky-red text-sm">
            {{ $errors->first() }}
        </div>
    @endif
    <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-lucky-secondary mb-1">Admin Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus class="lp-input">
        </div>
        <div>
            <label class="block text-sm font-medium text-lucky-secondary mb-1">Password</label>
            <input type="password" name="password" required class="lp-input">
        </div>
        <label class="flex items-center gap-2 text-sm text-lucky-muted">
            <input type="checkbox" name="remember" class="rounded bg-obsidian-950 border-obsidian-border"> Remember session
        </label>
        <button type="submit" class="w-full py-2.5 lp-btn-gold">Sign In to Admin</button>
    </form>
</div>
</body>
</html>
