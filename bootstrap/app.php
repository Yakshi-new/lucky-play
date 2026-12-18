<?php

use App\Http\Middleware\PerformanceHeadersMiddleware;
use App\Modules\Admin\Middleware\AdminAuthenticate;
use App\Modules\Admin\Middleware\RequireAdminPermission;
use App\Modules\Auth\Middleware\EnsureUserIsActive;
use App\Modules\PublicSite\Middleware\EnsureAgeVerified;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'admin.auth' => AdminAuthenticate::class,
            'admin.permission' => RequireAdminPermission::class,
            'user.active' => EnsureUserIsActive::class,
        ]);

        $middleware->prepend(PerformanceHeadersMiddleware::class);
        $middleware->appendToGroup('web', EnsureAgeVerified::class);
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            EnsureAgeVerified::class,
        );

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.login');
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
