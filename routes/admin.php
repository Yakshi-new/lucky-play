<?php

use App\Modules\Admin\Controllers\AdminAuthController;
use App\Modules\Admin\Controllers\AdminCoinController;
use App\Modules\Admin\Controllers\AdminDashboardController;
use App\Modules\Admin\Controllers\AdminGameController;
use App\Modules\Admin\Controllers\AdminManageController;
use App\Modules\Admin\Controllers\AdminPlanController;
use App\Modules\Admin\Controllers\AdminReportController;
use App\Modules\Admin\Controllers\AdminRoundController;
use App\Modules\Admin\Controllers\AdminUserController;
use App\Modules\Admin\Controllers\SuperAdminAuthController;
use Illuminate\Support\Facades\Route;

// Dedicated Super Admin Master Login URL (isolated from Partner Admin /admin/login & configured in .env)
$superAdminPath = trim((string) config('luckyplay.super_admin.path', 'super-admin'), '/') ?: 'super-admin';

Route::prefix($superAdminPath)->name('super-admin.')->group(function (): void {
    Route::get('/login', [SuperAdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [SuperAdminAuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.submit');

    Route::middleware(['admin.auth'])->group(function (): void {
        Route::post('/logout', [SuperAdminAuthController::class, 'logout'])->name('logout');
    });
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:admin-login')->name('login.submit');

    Route::middleware(['admin.auth'])->group(function (): void {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/', [AdminDashboardController::class, 'index'])
            ->middleware('admin.permission:dashboard.view')
            ->name('dashboard');

        Route::get('/users', [AdminUserController::class, 'index'])
            ->middleware('admin.permission:users.view')
            ->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])
            ->middleware('admin.permission:users.view')
            ->name('users.show');
        Route::post('/users/{user}/suspend', [AdminUserController::class, 'suspend'])
            ->middleware('admin.permission:users.suspend')
            ->name('users.suspend');
        Route::post('/users/{user}/unsuspend', [AdminUserController::class, 'unsuspend'])
            ->middleware('admin.permission:users.suspend')
            ->name('users.unsuspend');
        Route::post('/users/{user}/reset-pin', [AdminUserController::class, 'resetPin'])
            ->middleware(['admin.permission:users.suspend', 'throttle:pin-reset'])
            ->name('users.reset-pin');

        // Super User Exclusive: Admins & Plans Management
        Route::get('/plans', [AdminPlanController::class, 'index'])
            ->middleware('admin.permission:plans.manage')
            ->name('plans.index');
        Route::post('/plans', [AdminPlanController::class, 'store'])
            ->middleware('admin.permission:plans.manage')
            ->name('plans.store');
        Route::put('/plans/{plan}', [AdminPlanController::class, 'update'])
            ->middleware('admin.permission:plans.manage')
            ->name('plans.update');

        Route::get('/admins', [AdminManageController::class, 'index'])
            ->middleware('admin.permission:admins.manage')
            ->name('admins.index');
        Route::post('/admins', [AdminManageController::class, 'store'])
            ->middleware('admin.permission:admins.manage')
            ->name('admins.store');
        Route::get('/admins/{adminUser}', [AdminManageController::class, 'show'])
            ->middleware('admin.permission:admins.manage')
            ->name('admins.show');
        Route::post('/admins/{adminUser}/assign-plan', [AdminManageController::class, 'assignPlan'])
            ->middleware('admin.permission:admins.manage')
            ->name('admins.assign-plan');
        Route::post('/admins/{adminUser}/adjust-pool', [AdminManageController::class, 'adjustPool'])
            ->middleware('admin.permission:admins.manage')
            ->name('admins.adjust-pool');
        Route::post('/admins/{adminUser}/toggle-active', [AdminManageController::class, 'toggleActive'])
            ->middleware('admin.permission:admins.manage')
            ->name('admins.toggle-active');

        // Super User Exclusive: Games & Options Management
        Route::get('/games', [AdminGameController::class, 'index'])
            ->middleware('admin.permission:games.view')
            ->name('games.index');
        Route::post('/games', [AdminGameController::class, 'store'])
            ->middleware('admin.permission:games.manage')
            ->name('games.store');
        Route::get('/games/{game}/edit', [AdminGameController::class, 'edit'])
            ->middleware('admin.permission:games.view')
            ->name('games.edit');
        Route::put('/games/{game}', [AdminGameController::class, 'update'])
            ->middleware('admin.permission:games.manage')
            ->name('games.update');
        Route::post('/games/{game}/options', [AdminGameController::class, 'storeOption'])
            ->middleware('admin.permission:games.manage')
            ->name('games.options.store');
        Route::post('/game-options/{option}/toggle', [AdminGameController::class, 'toggleOption'])
            ->middleware('admin.permission:games.manage')
            ->name('games.options.toggle');

        Route::get('/rounds', [AdminRoundController::class, 'index'])
            ->middleware('admin.permission:rounds.monitor')
            ->name('rounds.index');
        Route::post('/rounds/{round}/cancel', [AdminRoundController::class, 'cancel'])
            ->middleware('admin.permission:rounds.cancel')
            ->name('rounds.cancel');

        Route::get('/coins', [AdminCoinController::class, 'index'])
            ->middleware('admin.permission:coins.view')
            ->name('coins.index');
        Route::post('/coins/adjust', [AdminCoinController::class, 'adjust'])
            ->middleware('admin.permission:coins.adjust')
            ->name('coins.adjust');
        Route::post('/coins/bonuses', [AdminCoinController::class, 'updateBonuses'])
            ->middleware('admin.permission:settings.manage')
            ->name('coins.bonuses');
        Route::get('/coins/export', [AdminCoinController::class, 'exportCsv'])
            ->middleware('admin.permission:reports.view')
            ->name('coins.export');

        Route::get('/reports', [AdminReportController::class, 'index'])
            ->middleware('admin.permission:reports.view')
            ->name('reports.index');
        Route::get('/audit', [AdminReportController::class, 'auditLogs'])
            ->middleware('admin.permission:audit.view')
            ->name('audit.index');
    });
});
