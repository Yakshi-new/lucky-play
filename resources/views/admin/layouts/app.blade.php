<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — LuckyPlay Admin</title>
    <link rel="stylesheet" href="{{ asset('css/luckyplay.css') }}">
</head>
<body class="lp-body min-h-screen antialiased">
@php($admin = \App\Modules\Admin\Support\OperatorContext::current())
@php($isSuper = \App\Modules\Admin\Support\OperatorContext::isSuperUser())
<div class="min-h-screen flex flex-col md:flex-row">
    <aside class="w-full md:w-64 bg-obsidian-900 border-b md:border-b-0 md:border-r border-obsidian-border flex-shrink-0 flex flex-col">
        <div class="p-5 border-b border-obsidian-border flex items-center gap-3">
            <img src="/images/luckyplay_logo.png" alt="LuckyPlay" class="w-9 h-9 rounded-xl border border-obsidian-border">
            <div>
                <div class="font-bold text-gold-400 leading-tight">{{ $isSuper ? 'LuckyPlay Master' : 'LuckyPlay Admin' }}</div>
                <div class="text-xs text-lucky-muted">{{ $isSuper ? $admin?->displayRoleName() : $admin?->role?->name }}</div>
            </div>
        </div>
        <nav class="p-3 space-y-1 text-sm">
            @if ($admin?->hasPermission('dashboard.view'))
                <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-gold-500/15 text-gold-400 font-semibold border border-gold-500/30' : 'text-lucky-secondary hover:bg-obsidian-850' }}">Dashboard</a>
            @endif
            @if ($admin?->hasPermission('users.view'))
                <a href="{{ route('admin.users.index') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.users.*') ? 'bg-gold-500/15 text-gold-400 font-semibold border border-gold-500/30' : 'text-lucky-secondary hover:bg-obsidian-850' }}">Players</a>
            @endif
            @if ($admin?->hasPermission('admins.manage'))
                <a href="{{ route('admin.admins.index') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.admins.*') ? 'bg-gold-500/15 text-gold-400 font-semibold border border-gold-500/30' : 'text-lucky-secondary hover:bg-obsidian-850' }}">Partner Admins</a>
            @endif
            @if ($admin?->hasPermission('plans.manage'))
                <a href="{{ route('admin.plans.index') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.plans.*') ? 'bg-gold-500/15 text-gold-400 font-semibold border border-gold-500/30' : 'text-lucky-secondary hover:bg-obsidian-850' }}">Admin Plans</a>
            @endif
            @if ($admin?->hasPermission('games.view'))
                <a href="{{ route('admin.games.index') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.games.*') ? 'bg-gold-500/15 text-gold-400 font-semibold border border-gold-500/30' : 'text-lucky-secondary hover:bg-obsidian-850' }}">Games & Options</a>
            @endif
            @if ($admin?->hasPermission('rounds.monitor'))
                <a href="{{ route('admin.rounds.index') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.rounds.*') ? 'bg-gold-500/15 text-gold-400 font-semibold border border-gold-500/30' : 'text-lucky-secondary hover:bg-obsidian-850' }}">Live Rounds & Results</a>
            @endif
            @if ($admin?->hasPermission('coins.view'))
                <a href="{{ route('admin.coins.index') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.coins.*') ? 'bg-gold-500/15 text-gold-400 font-semibold border border-gold-500/30' : 'text-lucky-secondary hover:bg-obsidian-850' }}">Coins & Ledger</a>
            @endif
            @if ($admin?->hasPermission('reports.view'))
                <a href="{{ route('admin.reports.index') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.reports.*') ? 'bg-gold-500/15 text-gold-400 font-semibold border border-gold-500/30' : 'text-lucky-secondary hover:bg-obsidian-850' }}">Reports</a>
            @endif
            @if ($admin?->hasPermission('audit.view'))
                <a href="{{ route('admin.audit.index') }}" class="block px-3 py-2 rounded-xl transition {{ request()->routeIs('admin.audit.*') ? 'bg-gold-500/15 text-gold-400 font-semibold border border-gold-500/30' : 'text-lucky-secondary hover:bg-obsidian-850' }}">Audit Logs</a>
            @endif
        </nav>
        <div class="p-4 border-t border-obsidian-border mt-auto text-xs text-lucky-muted">
            <div class="mb-2">IST: {{ now()->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }}</div>
            <form method="POST" action="{{ $isSuper ? route('super-admin.logout') : route('admin.logout') }}">
                @csrf
                <button type="submit" class="w-full px-3 py-2 rounded-xl bg-obsidian-850 border border-obsidian-border hover:border-lucky-red/50 hover:text-lucky-red text-lucky-secondary transition">Sign Out</button>
            </form>
        </div>
    </aside>

    <main class="flex-1 p-6 md:p-8 overflow-x-auto">
        <div class="max-w-7xl mx-auto">
            @if (session('success'))
                <div class="mb-4 px-4 py-3 rounded-xl bg-lucky-emerald/15 border border-lucky-green/40 text-lucky-green text-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-4 px-4 py-3 rounded-xl bg-lucky-red/15 border border-lucky-red/40 text-lucky-red text-sm">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </div>
    </main>
</div>
</body>
</html>
