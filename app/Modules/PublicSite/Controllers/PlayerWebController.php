<?php

namespace App\Modules\PublicSite\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Admin\Services\ReferralService;
use App\Modules\Auth\Services\OtpService;
use App\Modules\Auth\Services\PhoneAuthService;
use App\Modules\Games\Exceptions\RoundLockedException;
use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GamePrediction;
use App\Modules\Games\Models\GameRound;
use App\Modules\Games\Services\GameCacheService;
use App\Modules\Games\Services\PredictionService;
use App\Modules\Games\Services\RoundEngineService;
use App\Modules\Notifications\Models\PlayerNotification;
use App\Modules\Wallet\Exceptions\InsufficientBalanceException;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\DailyRewardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PlayerWebController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('play.dashboard');
        }

        $referralCode = strtoupper(trim((string) ($request->query('ref') ?: session('pending_referral_code', ''))));

        return view('public.auth.login', compact('referralCode'));
    }

    public function showRegister(Request $request, ReferralService $referralService): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('play.dashboard');
        }

        $referralCode = strtoupper(trim((string) ($request->query('ref') ?: session('pending_referral_code', ''))));
        if ($referralCode !== '') {
            session(['pending_referral_code' => $referralCode]);
        }
        $landingTarget = $referralCode !== '' ? $referralService->findActiveLandingTarget($referralCode) : null;
        $referralAdmin = $landingTarget['admin'] ?? $referralService->resolveDefaultHouseAdmin();
        $isHouseFallback = $landingTarget === null && $referralAdmin !== null;
        $joinBonusCoins = (int) SystemSetting::getValue('join_bonus_coins', config('luckyplay.wallet.join_bonus_coins', 100));

        return view('public.auth.register', compact('referralCode', 'referralAdmin', 'isHouseFallback', 'joinBonusCoins'));
    }

    public function guestPlay(): RedirectResponse
    {
        return redirect()->route('register')
            ->with('warning', 'Open guest play is disabled. Register with an Admin referral code via Mobile Number or Email.');
    }

    public function phoneRegister(Request $request, PhoneAuthService $phoneAuthService): RedirectResponse
    {
        $input = $request->all();
        $request->replace($request->except(['pin', 'password', 'password_confirmation']));
        $validated = Validator::make($input, [
            'full_name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'pin' => ['required', 'string', 'min:4', 'max:32'],
            'referral_code' => ['nullable', 'string', 'min:3', 'max:24'],
            'email' => ['nullable', 'email', 'max:255'],
        ])->validate();

        $result = $phoneAuthService->register(
            fullName: $validated['full_name'],
            rawPhone: $validated['phone'],
            pin: $validated['pin'],
            referralCode: $validated['referral_code'] ?? null,
            email: $validated['email'] ?? null,
            request: $request,
            tokenName: 'web-phone',
        );

        Auth::guard('web')->login($result['user']);
        $request->session()->regenerate();
        session()->forget('pending_referral_code');

        return redirect()->route('play.dashboard')->with('success', 'Welcome! Your account is active under Admin '.$result['user']->referral_code_used.'.');
    }

    public function phoneLogin(Request $request, PhoneAuthService $phoneAuthService): RedirectResponse
    {
        $input = $request->all();
        $request->replace($request->except(['pin', 'password', 'password_confirmation']));
        $validated = Validator::make($input, [
            'phone' => ['required', 'string', 'min:10', 'max:20'],
            'pin' => ['required', 'string', 'min:4', 'max:32'],
        ])->validate();

        $result = $phoneAuthService->login(
            rawPhone: $validated['phone'],
            pin: $validated['pin'],
            tokenName: 'web-phone',
        );

        Auth::guard('web')->login($result['user']);
        $request->session()->regenerate();

        return redirect()->route('play.dashboard')->with('success', 'Signed in successfully!');
    }

    public function sendOtp(Request $request, OtpService $otpService): RedirectResponse
    {
        $request->replace($request->except(['otp', 'pin', 'password', 'password_confirmation']));
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'full_name' => ['nullable', 'string', 'min:2', 'max:100'],
            'purpose' => ['nullable', 'in:register_verify,login'],
            'referral_code' => ['nullable', 'string', 'min:3', 'max:24'],
        ]);

        if (! empty($validated['referral_code'])) {
            session(['pending_referral_code' => strtoupper(trim($validated['referral_code']))]);
        }

        $otpService->sendOtp(
            email: $validated['email'],
            fullName: $validated['full_name'] ?? null,
            currentUser: Auth::guard('web')->user(),
            purpose: $validated['purpose'] ?? 'login',
            ipAddress: $request->ip(),
            referralCode: $validated['referral_code'] ?? session('pending_referral_code'),
        );

        return back()->withInput()->with('otp_sent_email', strtolower(trim($validated['email'])))
            ->with('success', 'A 6-digit security code has been sent to your email.');
    }

    public function verifyOtp(Request $request, OtpService $otpService): RedirectResponse
    {
        $input = $request->all();
        $request->replace($request->except(['otp', 'pin', 'password', 'password_confirmation']));
        $validated = Validator::make($input, [
            'email' => ['required', 'email', 'max:255'],
            'otp' => ['required', 'digits:6'],
            'purpose' => ['nullable', 'in:register_verify,login'],
            'referral_code' => ['nullable', 'string', 'min:3', 'max:24'],
        ])->validate();

        $result = $otpService->verifyOtp(
            email: $validated['email'],
            otpCode: $validated['otp'],
            currentUser: Auth::guard('web')->user(),
            purpose: $validated['purpose'] ?? 'login',
            tokenName: 'web-session',
            referralCode: $validated['referral_code'] ?? session('pending_referral_code'),
            request: $request,
        );

        Auth::guard('web')->login($result['user']);
        $request->session()->regenerate();
        session()->forget('pending_referral_code');

        return redirect()->route('play.dashboard')->with('success', 'Signed in successfully!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function dashboard(
        GameCacheService $cacheService,
        RoundEngineService $roundEngineService,
        DailyRewardService $dailyRewardService,
    ): View {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $games = $cacheService->getGamesCatalog();
        foreach ($games as $g) {
            if ($g->isPlayable()) {
                $roundEngineService->ensureFreshOpenRound($g);
            }
        }

        $user = Auth::guard('web')->user()->load(['wallet:id,user_id,balance', 'profile:id,user_id,full_name,total_games_played,total_wins', 'admin.role', 'admin.plan']);
        if ($user->admin) {
            $games = $games->filter(fn (Game $g) => $g->is_coming_soon || $user->admin->allowsGame($g->slug))->values();
        }

        $recentResults = $cacheService->getRecentOfficialResults(10);

        $dailyReward = $dailyRewardService->status($user);

        $referralSummary = [
            'enabled' => (bool) SystemSetting::getValue('player_referral_enabled', config('luckyplay.player_referrals.enabled', true)),
            'code' => $user->player_referral_code,
            'url' => $user->player_referral_code ? route('referral.landing', $user->player_referral_code) : null,
            'bonus_per_referral' => (int) SystemSetting::getValue('player_referral_bonus_coins', config('luckyplay.player_referrals.bonus_coins', 50)),
            'total_invited' => $user->referrals()->count(),
            'rewarded_count' => $user->referrals()->whereNotNull('referral_rewarded_at')->count(),
            'total_earned' => (int) CoinTransaction::query()
                ->where('user_id', $user->id)
                ->where('idempotency_key', 'like', 'player_ref_reward:%')
                ->sum('amount'),
            'recent_invitees' => $user->referrals()->select(['id', 'name', 'referral_rewarded_at', 'created_at'])->latest('id')->limit(6)->get(),
        ];

        return view('player.dashboard', compact('user', 'games', 'recentResults', 'dailyReward', 'referralSummary'));
    }

    public function playGame(string $slug, RoundEngineService $roundEngineService): View|RedirectResponse
    {
        $game = Game::query()->with('activeOptions')->where('slug', $slug)->firstOrFail();

        abort_if($game->is_coming_soon || ! $game->is_enabled, 404);

        $user = Auth::guard('web')->user()->load(['wallet', 'profile', 'admin.role', 'admin.plan']);
        if ($user->admin && ! $user->admin->allowsGame($game->slug)) {
            return redirect()->route('play.dashboard')->withErrors(['game' => 'This game is not enabled under your Admin\'s current plan.']);
        }

        $round = $roundEngineService->ensureFreshOpenRound($game);
        $recentResults = GameRound::query()
            ->with('result')
            ->where('game_id', $game->id)
            ->where('status', GameRound::STATUS_PUBLISHED)
            ->latest('round_number')
            ->limit(10)
            ->get();

        $myPredictions = $round
            ? GamePrediction::query()->with('option')->where('round_id', $round->id)->where('user_id', $user->id)->latest('id')->get()
            : collect();

        return view('player.game', compact('user', 'game', 'round', 'recentResults', 'myPredictions'));
    }

    public function gameState(string $slug, RoundEngineService $roundEngineService): JsonResponse
    {
        $game = Game::query()->with('activeOptions')->where('slug', $slug)->firstOrFail();
        abort_if($game->is_coming_soon || ! $game->is_enabled, 404);

        $user = Auth::guard('web')->user()->load('wallet', 'admin.role', 'admin.plan');
        if ($user->admin && (! $user->admin->isPlanActive() || ! $user->admin->allowsGame($slug))) {
            return response()->json([
                'error_code' => 'PLAN_EXPIRED',
                'message' => 'This game is unavailable because your Partner Admin plan has expired or excludes it.',
            ], 403);
        }

        $round = $roundEngineService->ensureFreshOpenRound($game);

        $recentResults = GameRound::query()
            ->with('result')
            ->where('game_id', $game->id)
            ->where('status', GameRound::STATUS_PUBLISHED)
            ->latest('round_number')
            ->limit(10)
            ->get()
            ->map(fn (GameRound $r) => [
                'round_id' => $r->id,
                'round_number' => $r->round_number,
                'result' => $r->result?->result_payload,
            ]);

        $myPredictionModels = $round
            ? GamePrediction::query()
                ->with('option')
                ->where('round_id', $round->id)
                ->where('user_id', $user->id)
                ->latest('id')
                ->get()
            : collect();

        $myPredictions = $myPredictionModels->map(fn (GamePrediction $p) => [
            'id' => $p->id,
            'option_id' => $p->game_option_id,
            'option_label' => $p->option?->label,
            'coins_staked' => $p->coins_staked,
            'potential_reward' => $p->potential_reward,
        ]);

        $optionTotals = $myPredictionModels
            ->groupBy('game_option_id')
            ->map(fn ($items) => (int) $items->sum('coins_staked'));

        return response()->json([
            'wallet_balance' => (int) ($user->wallet?->balance ?? 0),
            'round' => $round ? [
                'id' => $round->id,
                'round_number' => $round->round_number,
                'status' => $round->status,
                'starts_at_utc' => $round->starts_at->toIso8601ZuluString(),
                'locks_at_utc' => $round->locks_at->toIso8601ZuluString(),
                'total_predictions' => $round->total_predictions,
                'total_coins_staked' => $round->total_coins_staked,
            ] : null,
            'recent_results' => $recentResults,
            'my_predictions' => $myPredictions,
            'option_totals' => $optionTotals,
            'server_time_utc' => now()->toIso8601ZuluString(),
        ]);
    }

    public function placePrediction(Request $request, string $slug, PredictionService $predictionService): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'option_id' => ['required', 'integer'],
            'coins' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:128'],
        ]);

        try {
            $prediction = $predictionService->placePrediction(
                user: $request->user(),
                gameSlug: $slug,
                optionId: (int) $validated['option_id'],
                coinsStaked: (int) $validated['coins'],
                idempotencyKey: $validated['idempotency_key'],
            );

            if ($request->expectsJson()) {
                $user = $request->user()->fresh('wallet');
                $round = $prediction->round()->first();
                $myPredictionModels = $round
                    ? GamePrediction::query()
                        ->with('option')
                        ->where('round_id', $round->id)
                        ->where('user_id', $user->id)
                        ->latest('id')
                        ->get()
                    : collect();

                $optionTotals = $myPredictionModels
                    ->groupBy('game_option_id')
                    ->map(fn ($items) => (int) $items->sum('coins_staked'));

                return response()->json([
                    'message' => 'Prediction confirmed!',
                    'wallet_balance' => (int) ($user->wallet?->balance ?? 0),
                    'prediction' => [
                        'id' => $prediction->id,
                        'option_id' => $prediction->game_option_id,
                        'coins_staked' => $prediction->coins_staked,
                        'potential_reward' => $prediction->potential_reward,
                    ],
                    'option_totals' => $optionTotals,
                    'my_predictions' => $myPredictionModels->map(fn (GamePrediction $p) => [
                        'id' => $p->id,
                        'option_id' => $p->game_option_id,
                        'option_label' => $p->option?->label,
                        'coins_staked' => $p->coins_staked,
                        'potential_reward' => $p->potential_reward,
                    ]),
                    'round' => $round ? [
                        'id' => $round->id,
                        'round_number' => $round->round_number,
                        'status' => $round->status,
                        'total_predictions' => $round->total_predictions,
                        'total_coins_staked' => $round->total_coins_staked,
                    ] : null,
                ], 201);
            }

            return back()->with('success', 'Prediction confirmed!');
        } catch (InsufficientBalanceException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Insufficient Lucky Coins balance for this action.',
                ], 422);
            }

            return back()->withErrors(['coins' => 'Insufficient Lucky Coins balance for this action.']);
        } catch (RoundLockedException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 409);
            }

            return back()->withErrors(['round' => $e->getMessage()]);
        }
    }

    public function claimDailyReward(Request $request, DailyRewardService $dailyRewardService): RedirectResponse
    {
        $reward = $dailyRewardService->claim($request->user());

        return back()->with('success', "Claimed {$reward->coins_awarded} Daily Lucky Coins (Streak Day {$reward->streak_day})!");
    }

    public function history(Request $request, RoundEngineService $roundEngineService): View
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $user = $request->user()->load('wallet');
        $predictions = GamePrediction::query()
            ->with(['round.game', 'round.result', 'option'])
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate(20);

        $transactions = CoinTransaction::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate(20, ['*'], 'tx_page');

        return view('player.history', compact('user', 'predictions', 'transactions'));
    }

    public function profile(Request $request): View
    {
        $user = $request->user()->load(['wallet', 'profile', 'guestAccount']);

        return view('player.profile', compact('user'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $user = $request->user();
        $user->forceFill(['name' => $validated['full_name']])->save();
        $user->profile?->forceFill(['full_name' => $validated['full_name']])->save();

        return back()->with('success', 'Profile updated successfully.');
    }

    public function notifications(Request $request, RoundEngineService $roundEngineService): View
    {
        $roundEngineService->tickExpiredRoundsIfNeeded();
        $user = $request->user();
        $notifications = PlayerNotification::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate(20);

        PlayerNotification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('player.notifications', compact('user', 'notifications'));
    }
}
