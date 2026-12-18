<?php

namespace App\Modules\Admin\Middleware;

use App\Modules\Admin\Support\OperatorContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('super_admin')->check()) {
            $superAdmin = Auth::guard('super_admin')->user();
            if ($superAdmin && $superAdmin->is_active) {
                return $next($request);
            }

            Auth::guard('super_admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('super-admin.login')->withErrors([
                'email' => 'This Super Admin account is inactive.',
            ]);
        }

        $guard = Auth::guard('admin');

        if (! $guard->check()) {
            $superPath = config('luckyplay.super_admin.path', 'super-admin');
            if ($superPath !== '' && str_starts_with(ltrim($request->path(), '/'), $superPath)) {
                return redirect()->route('super-admin.login');
            }

            return redirect()->route('admin.login');
        }

        $admin = $guard->user();
        if (! $admin || ! $admin->is_active || ! OperatorContext::current()) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors([
                'email' => 'This admin account is inactive.',
            ]);
        }

        return $next($request);
    }
}
