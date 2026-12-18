@extends('admin.layouts.app')
@section('title', 'Admin Audit Logs')

@section('content')
<h1 class="text-2xl font-bold text-white mb-6">Master &amp; Admin Activity Audit Log</h1>

@if (($superLogs ?? collect())->isNotEmpty())
    <div class="bg-slate-900 border border-amber-500/35 rounded-2xl overflow-hidden mb-6">
        <div class="px-4 py-3 bg-slate-950 border-b border-slate-800 text-xs uppercase font-bold text-amber-400">Super Admin Activity (Isolated Log)</div>
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-950 text-slate-400 uppercase text-xs">
                <tr>
                    <th class="px-4 py-3">Super Admin</th>
                    <th class="px-4 py-3">Action</th>
                    <th class="px-4 py-3">Target</th>
                    <th class="px-4 py-3">IP</th>
                    <th class="px-4 py-3">Timestamp (IST)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach ($superLogs as $sLog)
                    <tr>
                        <td class="px-4 py-3 text-amber-300 font-semibold">{{ $sLog->superAdmin?->name ?? 'Super Admin' }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-amber-200">{{ $sLog->action }}</td>
                        <td class="px-4 py-3 text-xs text-slate-300">{{ $sLog->target_type ? class_basename($sLog->target_type) . ' #' . $sLog->target_id : '—' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-400">{{ $sLog->ip_address }}</td>
                        <td class="px-4 py-3 text-xs text-slate-400">{{ $sLog->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i:s A') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

<div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-950 text-slate-400 uppercase text-xs">
            <tr>
                <th class="px-4 py-3">Admin</th>
                <th class="px-4 py-3">Action</th>
                <th class="px-4 py-3">Target</th>
                <th class="px-4 py-3">IP</th>
                <th class="px-4 py-3">Timestamp (IST)</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
            @forelse ($logs as $log)
                <tr>
                    <td class="px-4 py-3 text-white">{{ $log->admin?->name ?? 'System' }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-amber-300">{{ $log->action }}</td>
                    <td class="px-4 py-3 text-xs text-slate-300">{{ $log->target_type ? class_basename($log->target_type) . ' #' . $log->target_id : '—' }}</td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $log->ip_address }}</td>
                    <td class="px-4 py-3 text-xs text-slate-400">{{ $log->created_at?->setTimezone('Asia/Kolkata')->format('d M Y, h:i:s A') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No admin activity logged yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
