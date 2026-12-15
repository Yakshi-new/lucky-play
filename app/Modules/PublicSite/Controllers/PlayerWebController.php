<?php

namespace App\Modules\PublicSite\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Services\GuestAuthService;
use App\Modules\Auth\Services\OtpService;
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
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlayerWebController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('play.dashboard');
        }

        return view('public.auth.login');
    }

    public function showRegister(): View
    {
        return view('public.auth.register');
    }

    public function guestPlay(Request $request, GuestAuthService $guestAuthService): RedirectResponse
    {
        $deviceId = $request->cookie('luckyplay_web_device') ?: (string) Str::uuid();
        $result = $guestAuthService->provisionOrResume($deviceId, 'web-guest');

        Auth::guard('web')->login($result['user']);
        $request->session()->regenerate();

        return redirect()->route('play.dashboard')
            ->withCookie(cookie('luckyplay_web_device', $deviceId, 60 * 24 * 365))
            ->with('success', $result['is_new']
                ? 'Welcome! Your Guest account received 500 free Lucky Coins.'
                : 'Welcome back to your Guest session!');
    }

    public function sendOtp(Request $request, OtpService $otpService): RedirectResponse
    {
        $request->replace($request->except(['otp', 'password', 'password_confirmation']));
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'full_name' => ['nullable', 'string', 'min:2', 'max:100'],
            'purpose' => ['nullable', 'in:register_verify,login'],
        ]);

        $otpService->sendOtp(
            email: $validated['email'],
            fullName: $validated['full_name'] ?? null,
            currentUser: Auth::guard('web')->user(),
            purpose: $validated['purpose'] ?? 'register_verify',
            ipAddress: $request->ip(),
        );

        return back()->withInput()->with('otp_sent_email', strtolower(trim($validated['email'])))
            ->with('success', 'A 6-digit verification code has been sent to your email.');
    }

    public function verifyOtp(Request $request, OtpService $otpService): RedirectResponse
    {
        $input = $request->all();
        $request->replace($request->except(['otp', 'password', 'password_confirmation']));
        $validated = Validator::make($input, [
            'email' => ['required', 'email', 'max:255'],
            'otp' => ['required', 'digits:6'],
            'purpose' => ['nullable', 'in:register_verify,login'],
        ])->validate();

        $result = $otpService->verifyOtp(
            email: $validated['email'],
            otpCode: $validated['otp'],
            currentUser: Auth::guard('web')->user(),
            purpose: $validated['purpose'] ?? 'register_verify',
            tokenName: 'web-session',
        );

        Auth::guard('web')->login($result['user']);
        $request->session()->regenerate();

        $msg = $result['bonus_awarded'] > 0
            ? "Verified! +{$result['bonus_awarded']} Lucky Coins added to your wallet."
            : 'Signed in successfully!';

        return redirect()->route('play.dashboard')->with('success', $msg);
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

        $user = Auth::guard('web')->user()->load(['wallet', 'profile']);

        $recentResults = GameRound::query()
            ->with(['game', 'result'])
            ->where('status', GameRound::STATUS_PUBLISHED)
            ->latest('published_at')
            ->limit(10)
            ->get();

        $dailyReward = $dailyRewardService->status($user);

        return view('player.dashboard', compact('user', 'games', 'recentResults', 'dailyReward'));
    }

    public function playGame(string $slug, RoundEngineService $roundEngineService): View
    {
        $game = Game::query()->with('activeOptions')->where('slug', $slug)->firstOrFail();

        abort_if($game->is_coming_soon || ! $game->is_enabled, 404);

        $round = $roundEngineService->ensureFreshOpenRound($game);
        $user = Auth::guard('web')->user()->load(['wallet', 'profile']);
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

        $round = $roundEngineService->ensureFreshOpenRound($game);
        $user = Auth::guard('web')->user()->load('wallet');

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

        $myPredictions = $round
            ? GamePrediction::query()
                ->with('option')
                ->where('round_id', $round->id)
                ->where('user_id', $user->id)
                ->latest('id')
                ->get()
                ->map(fn (GamePrediction $p) => [
                    'id' => $p->id,
                    'option_label' => $p->option?->label,
                    'coins_staked' => $p->coins_staked,
                    'potential_reward' => $p->potential_reward,
                ])
            : collect();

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
            'server_time_utc' => now()->toIso8601ZuluString(),
        ]);
    }

    public function placePrediction(Request $request, string $slug, PredictionService $predictionService): RedirectResponse
    {
        $validated = $request->validate([
            'option_id' => ['required', 'integer'],
            'coins' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['required', 'string', 'min:8', 'max:128'],
        ]);

        try {
            $predictionService->placePrediction(
                user: $request->user(),
                gameSlug: $slug,
                optionId: (int) $validated['option_id'],
                coinsStaked: (int) $validated['coins'],
                idempotencyKey: $validated['idempotency_key'],
            );

            return back()->with('success', 'Prediction confirmed!');
        } catch (InsufficientBalanceException $e) {
            if ($e->isGuest) {
                return redirect()->route('register')
                    ->with('warning', $e->getMessage());
            }

            return back()->withErrors(['coins' => $e->getMessage()]);
        } catch (RoundLockedException $e) {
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
