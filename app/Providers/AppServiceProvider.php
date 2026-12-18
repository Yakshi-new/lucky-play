<?php

namespace App\Providers;

use App\Modules\Admin\Models\SuperAdmin;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Admin\Support\OperatorContext;
use App\Modules\Games\Contracts\ResultGeneratorInterface;
use App\Modules\Games\Services\CsprngResultGenerator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ResultGeneratorInterface::class, CsprngResultGenerator::class);
    }

    public function boot(): void
    {
        if (app()->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('guest', function (Request $request) {
            return Limit::perHour(60)->by($request->ip());
        });

        RateLimiter::for('otp', function (Request $request) {
            $email = strtolower((string) $request->input('email', ''));

            return [
                Limit::perMinute(5)->by($request->ip()),
                Limit::perMinute(3)->by($email ?: $request->ip()),
            ];
        });

        RateLimiter::for('otp-verify', function (Request $request) {
            $email = strtolower((string) $request->input('email', ''));

            return [
                Limit::perMinute(15)->by($request->ip()),
                Limit::perMinute(10)->by($email ?: $request->ip()),
            ];
        });

        RateLimiter::for('phone-login', function (Request $request) {
            $digits = preg_replace('/\D+/', '', trim((string) $request->input('phone', ''))) ?? '';
            $phoneKey = strlen($digits) === 10 ? '+91'.$digits : $digits;

            return [
                Limit::perMinute(10)->by($request->ip()),
                Limit::perMinute(5)->by($phoneKey !== '' ? $phoneKey : $request->ip()),
            ];
        });

        RateLimiter::for('admin-login', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));

            return [
                Limit::perMinute(10)->by($request->ip()),
                Limit::perMinute(5)->by($email ?: $request->ip()),
            ];
        });

        RateLimiter::for('pin-reset', function (Request $request) {
            $operator = OperatorContext::current();
            $key = $operator ? ($operator instanceof SuperAdmin ? 'super:'.$operator->id : 'admin:'.$operator->id) : $request->ip();

            return Limit::perMinute(10)->by('pin_reset:'.$key);
        });

        RateLimiter::for('predictions', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        View::composer(['public.*', 'player.*'], function ($view): void {
            $guestDefault = (int) config('luckyplay.wallet.initial_guest_coins', 500);
            $regDefault = (int) config('luckyplay.wallet.email_verification_bonus', 2000);
            $dailyDefault = (int) config('luckyplay.wallet.daily_reward_coins', 100);

            try {
                $guestInitialCoins = (int) SystemSetting::getValue('guest_initial_coins', $guestDefault);
                $registrationBonusCoins = (int) SystemSetting::getValue('registration_bonus_coins', $regDefault);
                $dailyRewardCoins = (int) SystemSetting::getValue('daily_reward_coins', $dailyDefault);
            } catch (Throwable) {
                $guestInitialCoins = $guestDefault;
                $registrationBonusCoins = $regDefault;
                $dailyRewardCoins = $dailyDefault;
            }

            $view->with([
                'guestInitialCoins' => $guestInitialCoins,
                'registrationBonusCoins' => $registrationBonusCoins,
                'dailyRewardCoins' => $dailyRewardCoins,
            ]);
        });
    }
}
