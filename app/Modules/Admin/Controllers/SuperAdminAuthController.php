<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Services\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SuperAdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('super_admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.super-login');
    }

    public function login(Request $request, AdminAuditService $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('super_admin')->attempt([
            'email' => strtolower(trim($credentials['email'])),
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Invalid Super Admin credentials.',
            ])->onlyInput('email');
        }

        // Keep super_admin session isolated from any partner admin session
        if (Auth::guard('admin')->check()) {
            Auth::guard('admin')->logout();
        }

        $request->session()->regenerate();
        $superAdmin = Auth::guard('super_admin')->user();
        $superAdmin->forceFill(['last_login_at' => now()])->save();

        $audit->log($superAdmin, 'super_admin.login', null, null, null, ['email' => $superAdmin->email], $request);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request, AdminAuditService $audit): RedirectResponse
    {
        $superAdmin = Auth::guard('super_admin')->user();
        if ($superAdmin) {
            $audit->log($superAdmin, 'super_admin.logout', null, null, null, null, $request);
        }

        Auth::guard('super_admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('super-admin.login');
    }
}
