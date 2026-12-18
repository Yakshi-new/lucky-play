<?php

use App\Modules\Admin\Services\ReferralService;
use App\Modules\PublicSite\Controllers\PlayerWebController;
use App\Modules\PublicSite\Controllers\PublicSiteController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Informational & SEO Pages
Route::get('/', [PublicSiteController::class, 'home'])->name('home');
Route::get('/r/{code}', [PublicSiteController::class, 'referralLanding'])->name('referral.landing');
Route::get('/about', [PublicSiteController::class, 'about'])->name('about');
Route::get('/games', [PublicSiteController::class, 'games'])->name('games');
Route::get('/how-to-play', [PublicSiteController::class, 'howToPlay'])->name('how-to-play');
Route::get('/leaderboard', [PublicSiteController::class, 'leaderboard'])->name('leaderboard');
Route::get('/faqs', [PublicSiteController::class, 'faqs'])->name('faqs');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('contact');
Route::post('/contact', [PublicSiteController::class, 'submitContact'])->name('contact.submit');
Route::get('/privacy-policy', [PublicSiteController::class, 'privacy'])->name('privacy');
Route::get('/terms-and-conditions', [PublicSiteController::class, 'terms'])->name('terms');

Route::get('/download/app', function (Request $request, ReferralService $referralService) {
    $refCode = strtoupper(trim((string) ($request->query('ref') ?: session('pending_referral_code', ''))));
    if ($refCode !== '') {
        $target = $referralService->findActiveLandingTarget($refCode);
        if ($target) {
            $referralService->recordDownloadClick(
                $target['admin'],
                $request,
                $target['referrer'],
                $target['referral_code'],
            );
            session(['pending_referral_code' => $target['referral_code']]);
        }
    }

    $releaseCandidates = [
        public_path('downloads/luckyplay-release.apk'),
        storage_path('app/luckyplay-release.apk'),
    ];
    $debugCandidates = [
        base_path('../android/app/build/outputs/apk/debug/app-debug.apk'),
        storage_path('app/luckyplay-debug.apk'),
    ];

    $apkPath = null;
    $isLocalOrTesting = app()->environment(['local', 'testing']);

    // On local LAN dev/testing, prefer the freshly built LAN debug APK unless ?channel=release is requested
    if ($isLocalOrTesting && $request->query('channel') !== 'release') {
        $apkPath = collect($debugCandidates)->first(fn (string $path) => is_file($path));
    }

    if (! $apkPath) {
        $apkPath = collect($releaseCandidates)->first(fn (string $path) => is_file($path));
    }

    if (! $apkPath && ($isLocalOrTesting || config('app.debug'))) {
        $apkPath = collect($debugCandidates)->first(fn (string $path) => is_file($path));
    }

    abort_if(! $apkPath, 404, 'Android APK is not available yet.');

    $downloadName = str_contains(basename($apkPath), 'debug') ? 'LuckyPlay-debug.apk' : 'LuckyPlay.apk';

    return response()->download($apkPath, $downloadName, [
        'Content-Type' => 'application/vnd.android.package-archive',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->name('download.app');

Route::get('/age-verification', fn () => view('public.age-verification'))->name('age-verification.show');
Route::post('/age-verification', function (Request $request) {
    $validated = $request->validate([
        'age_confirmed' => ['required', 'in:yes,no'],
    ]);

    if ($validated['age_confirmed'] !== 'yes') {
        return response()->view('public.age-verification', ['denied' => true], 403);
    }

    $returnTo = $request->session()->pull('age_verification.return_to', route('home'));
    if (! is_string($returnTo) || ! str_starts_with($returnTo, '/') || str_starts_with($returnTo, '//')) {
        $returnTo = route('home');
    }

    return redirect()->to($returnTo)->cookie(cookie()->forever('luckyplay_age_verified', '1'));
})->name('age-verification.store');

// Player Web Authentication (Mobile + PIN & Email OTP under Admin Referral)
Route::get('/login', [PlayerWebController::class, 'showLogin'])->name('login');
Route::get('/register', [PlayerWebController::class, 'showRegister'])->name('register');
Route::post('/auth/guest-play', [PlayerWebController::class, 'guestPlay'])->name('web.guest');
Route::post('/auth/phone/register', [PlayerWebController::class, 'phoneRegister'])->middleware('throttle:guest')->name('web.phone.register');
Route::post('/auth/phone/login', [PlayerWebController::class, 'phoneLogin'])->middleware('throttle:phone-login')->name('web.phone.login');
Route::post('/auth/otp/send', [PlayerWebController::class, 'sendOtp'])->middleware('throttle:otp')->name('web.otp.send');
Route::post('/auth/otp/verify', [PlayerWebController::class, 'verifyOtp'])->middleware('throttle:otp')->name('web.otp.verify');
Route::post('/logout', [PlayerWebController::class, 'logout'])->name('logout');

// Player Web Interface
Route::middleware(['auth:web', 'user.active'])->group(function (): void {
    Route::get('/play', [PlayerWebController::class, 'dashboard'])->name('play.dashboard');
    Route::get('/play/{slug}', [PlayerWebController::class, 'playGame'])->name('play.game');
    Route::get('/play/{slug}/state', [PlayerWebController::class, 'gameState'])->name('play.game.state');
    Route::post('/play/{slug}/predict', [PlayerWebController::class, 'placePrediction'])->name('play.predict');
    Route::post('/wallet/daily-reward', [PlayerWebController::class, 'claimDailyReward'])->name('play.daily-reward');
    Route::get('/history', [PlayerWebController::class, 'history'])->name('play.history');
    Route::get('/profile', [PlayerWebController::class, 'profile'])->name('play.profile');
    Route::put('/profile', [PlayerWebController::class, 'updateProfile'])->name('play.profile.update');
    Route::get('/notifications', [PlayerWebController::class, 'notifications'])->name('play.notifications');
});

// Separate Admin Portal
require __DIR__.'/admin.php';
