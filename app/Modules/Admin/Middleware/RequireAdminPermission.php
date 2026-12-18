<?php

namespace App\Modules\Admin\Middleware;

use App\Modules\Admin\Support\OperatorContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdminPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $operator = OperatorContext::current();

        if (! $operator || ! $operator->hasPermission($permission)) {
            abort(403, 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
