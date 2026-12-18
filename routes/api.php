<?php

use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\GameController;
use App\Http\Controllers\Api\V1\HistoryController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\WalletController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    // Public Configuration & Catalog
    Route::get('/app/config', AppConfigController::class);
    Route::get('/games', [GameController::class, 'index']);
    Route::get('/games/{slug}/current-round', [GameController::class, 'currentRound']);
    Route::get('/games/{slug}/results', [GameController::class, 'results']);
    Route::get('/results', [HistoryController::class, 'allResults']);
    Route::get('/leaderboard', [HistoryController::class, 'leaderboard']);

    // Phone + PIN, Email OTP & Referral Attribution
    Route::post('/auth/guest', [AuthController::class, 'guest'])->middleware('throttle:guest');
    Route::post('/auth/phone/register', [AuthController::class, 'phoneRegister'])->middleware('throttle:guest');
    Route::post('/auth/phone/login', [AuthController::class, 'phoneLogin'])->middleware('throttle:phone-login');
    Route::post('/auth/otp/send', [AuthController::class, 'sendOtp'])->middleware('throttle:otp');
    Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:otp-verify');
    Route::get('/referral/resolve', [AuthController::class, 'resolvePendingReferral']);
    Route::get('/referral/{code}', [AuthController::class, 'referralInfo']);

    // Sanctum Broadcasting Channel Auth for Android & WebSocket clients
    Route::post('/broadcasting/auth', function (Request $request) {
        return Broadcast::auth($request);
    })->middleware(['auth:sanctum', 'user.active']);

    // Authenticated Player Endpoints
    Route::middleware(['auth:sanctum', 'user.active'])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/me', [ProfileController::class, 'me']);
        Route::put('/me/profile', [ProfileController::class, 'update']);
        Route::get('/referrals', [ProfileController::class, 'referrals']);

        Route::post('/games/{slug}/predict', [GameController::class, 'predict'])->middleware('throttle:predictions');

        Route::get('/wallet', [WalletController::class, 'show']);
        Route::post('/wallet/daily-reward', [WalletController::class, 'claimDailyReward']);

        Route::get('/history/predictions', [HistoryController::class, 'predictions']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    });
});
