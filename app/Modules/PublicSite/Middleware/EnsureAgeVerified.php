<?php

namespace App\Modules\PublicSite\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAgeVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $superPath = trim((string) config('luckyplay.super_admin.path', 'super-admin'), '/') ?: 'super-admin';

        if (
            $request->routeIs('age-verification.*')
            || $request->is('admin', 'admin/*', $superPath, $superPath.'/*')
            || $request->cookie('luckyplay_age_verified') === '1'
        ) {
            return $next($request);
        }

        $request->session()->put('age_verification.return_to', $request->getRequestUri());

        return redirect()->route('age-verification.show');
    }
}
