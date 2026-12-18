<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Services\AdminAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request, AdminAuditService $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('admin')->attempt([
            'email' => strtolower(trim($credentials['email'])),
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Invalid admin credentials or inactive account.',
            ])->onlyInput('email');
        }

        if (Auth::guard('super_admin')->check()) {
            Auth::guard('super_admin')->logout();
        }

        $request->session()->regenerate();
        $admin = Auth::guard('admin')->user();
        $admin->forceFill(['last_login_at' => now()])->save();

        $audit->log($admin, 'admin.login', null, null, null, ['email' => $admin->email], $request);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request, AdminAuditService $audit): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        if ($admin) {
            $audit->log($admin, 'admin.logout', null, null, null, null, $request);
        }

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
