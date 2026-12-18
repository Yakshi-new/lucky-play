<?php

namespace App\Modules\Admin\Services;

use App\Models\User;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Admin\Models\ReferralAttribution;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReferralService
{
    public function normalizeCode(?string $code): string
    {
        return strtoupper(trim((string) $code));
    }

    public function playerReferralsEnabled(): bool
    {
        return (bool) SystemSetting::getValue(
            'player_referral_enabled',
            config('luckyplay.player_referrals.enabled', true)
        );
    }

    public function findActiveAdminByCode(?string $code): ?AdminUser
    {
        $normalized = $this->normalizeCode($code);
        if ($normalized === '') {
            return null;
        }

        return AdminUser::query()
            ->with(['role', 'plan'])
            ->where('referral_code', $normalized)
            ->first();
    }

    public function findActivePlayerByCode(?string $code): ?User
    {
        $normalized = $this->normalizeCode($code);
        if ($normalized === '') {
            return null;
        }

        return User::query()
            ->with(['admin.role', 'admin.plan', 'profile'])
            ->where('player_referral_code', $normalized)
            ->where('status', 'active')
            ->first();
    }

    public function resolveDefaultHouseAdmin(): ?AdminUser
    {
        $defaultCode = $this->normalizeCode((string) config('luckyplay.default_referral_code', ''));
        if ($defaultCode === '') {
            return null;
        }

        $house = $this->findActiveAdminByCode($defaultCode);
        if (! $house || ! $house->is_active || ! $house->isPlanActive() || ! $house->hasRemainingPlayerSlots()) {
            return null;
        }

        return $house;
    }

    /**
     * Resolve a referral target (Partner Admin, Inviting Player -> inherited Partner Admin, or House fallback).
     *
     * @return array{admin: AdminUser, referrer: ?User, code_used: string}
     */
    public function resolveTargetByCode(?string $code): array
    {
        $normalized = $this->normalizeCode($code);

        if ($normalized === '') {
            $house = $this->resolveDefaultHouseAdmin();
            if ($house) {
                return [
                    'admin' => $house,
                    'referrer' => null,
                    'code_used' => $house->referral_code,
                ];
            }

            throw ValidationException::withMessages([
                'referral_code' => ['An Admin or Player referral code is required to register and play.'],
            ]);
        }

        // 1) Try Partner Admin referral code first
        $admin = $this->findActiveAdminByCode($normalized);
        if ($admin) {
            if (! $admin->is_active) {
                throw ValidationException::withMessages([
                    'referral_code' => ['Invalid or inactive Admin referral code.'],
                ]);
            }

            if (! $admin->isPlanActive()) {
                throw ValidationException::withMessages([
                    'referral_code' => ['This Admin\'s plan is currently expired or suspended.'],
                ]);
            }

            if (! $admin->hasRemainingPlayerSlots()) {
                throw ValidationException::withMessages([
                    'referral_code' => ['This Admin has reached the maximum player limit for their current plan.'],
                ]);
            }

            return [
                'admin' => $admin,
                'referrer' => null,
                'code_used' => $admin->referral_code,
            ];
        }

        // 2) Try Player-to-Player referral code (inherits inviting player's Partner Admin)
        if ($this->playerReferralsEnabled()) {
            $referrer = $this->findActivePlayerByCode($normalized);
            if ($referrer) {
                $inheritedAdmin = $referrer->admin;
                if (! $inheritedAdmin || ! $inheritedAdmin->is_active || ! $inheritedAdmin->isPlanActive()) {
                    throw ValidationException::withMessages([
                        'referral_code' => ['The Partner Admin club for this invite code is currently inactive or expired.'],
                    ]);
                }

                if (! $inheritedAdmin->hasRemainingPlayerSlots()) {
                    throw ValidationException::withMessages([
                        'referral_code' => ['This club has reached its maximum player limit for its current plan.'],
                    ]);
                }

                return [
                    'admin' => $inheritedAdmin,
                    'referrer' => $referrer,
                    'code_used' => $referrer->player_referral_code,
                ];
            }
        }

        throw ValidationException::withMessages([
            'referral_code' => ['Invalid or inactive referral code.'],
        ]);
    }

    /**
     * Resolve landing/info target without throwing validation exceptions.
     *
     * @return array{type: 'admin'|'player', admin: AdminUser, referrer: ?User, referral_code: string, display_name: string}|null
     */
    public function findActiveLandingTarget(?string $code): ?array
    {
        $normalized = $this->normalizeCode($code);
        if ($normalized === '') {
            return null;
        }

        $admin = $this->findActiveAdminByCode($normalized);
        if ($admin && $admin->is_active && $admin->isPlanActive()) {
            return [
                'type' => 'admin',
                'admin' => $admin,
                'referrer' => null,
                'referral_code' => $admin->referral_code,
                'display_name' => $admin->brand_name ?: $admin->name,
            ];
        }

        if ($this->playerReferralsEnabled()) {
            $player = $this->findActivePlayerByCode($normalized);
            if ($player && $player->admin && $player->admin->is_active && $player->admin->isPlanActive()) {
                return [
                    'type' => 'player',
                    'admin' => $player->admin,
                    'referrer' => $player,
                    'referral_code' => $player->player_referral_code,
                    'display_name' => ($player->profile?->full_name ?? $player->name).' • '.($player->admin->brand_name ?: $player->admin->name),
                ];
            }
        }

        return null;
    }

    public function resolveValidAdminOrFail(?string $code): AdminUser
    {
        return $this->resolveTargetByCode($code)['admin'];
    }

    public function recordDownloadClick(AdminUser $admin, Request $request, ?User $referrer = null, ?string $code = null): ReferralAttribution
    {
        $ipHash = hash('sha256', (string) $request->ip().'|'.config('app.key'));
        $uaHash = hash('sha256', (string) $request->userAgent());

        return ReferralAttribution::query()->create([
            'admin_user_id' => $admin->id,
            'referred_by_user_id' => $referrer?->id,
            'referral_code' => $code ? $this->normalizeCode($code) : $admin->referral_code,
            'ip_hash' => $ipHash,
            'user_agent_hash' => $uaHash,
            'clicked_at' => now(),
            'expires_at' => now()->addHours(2),
        ]);
    }

    public function resolvePendingReferral(Request $request): ?AdminUser
    {
        $attribution = $this->resolvePendingAttribution($request);

        return $attribution?->admin;
    }

    public function resolvePendingAttribution(Request $request): ?ReferralAttribution
    {
        $ipHash = hash('sha256', (string) $request->ip().'|'.config('app.key'));

        $attribution = ReferralAttribution::query()
            ->with(['admin.plan', 'admin.role', 'referrer'])
            ->where('ip_hash', $ipHash)
            ->whereNull('claimed_by_user_id')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $attribution || ! $attribution->admin || ! $attribution->admin->isPlanActive()) {
            return null;
        }

        return $attribution;
    }

    public function markClaimed(AdminUser $admin, User $user, Request $request): void
    {
        $ipHash = hash('sha256', (string) $request->ip().'|'.config('app.key'));

        ReferralAttribution::query()
            ->where('admin_user_id', $admin->id)
            ->where('ip_hash', $ipHash)
            ->whereNull('claimed_by_user_id')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->limit(1)
            ->update(['claimed_by_user_id' => $user->id]);
    }

    /**
     * Award a one-time single-level referrer bonus when an invited player completes their 1st game entry.
     */
    public function rewardReferrerOnFirstPlay(
        User $invitee,
        WalletService $walletService,
        NotificationService $notificationService,
    ): void {
        if (! $invitee->referred_by_user_id || $invitee->referral_rewarded_at !== null) {
            return;
        }

        if (! $this->playerReferralsEnabled()) {
            return;
        }

        $bonusCoins = (int) SystemSetting::getValue(
            'player_referral_bonus_coins',
            config('luckyplay.player_referrals.bonus_coins', 50)
        );
        if ($bonusCoins <= 0) {
            return;
        }

        $dailyCap = max(1, (int) SystemSetting::getValue(
            'player_referral_daily_cap',
            config('luckyplay.player_referrals.daily_cap', 10)
        ));

        DB::transaction(function () use ($invitee, $bonusCoins, $dailyCap, $walletService, $notificationService): void {
            $lockedInvitee = User::query()->where('id', $invitee->id)->lockForUpdate()->first();
            if (! $lockedInvitee || ! $lockedInvitee->referred_by_user_id || $lockedInvitee->referral_rewarded_at !== null) {
                return;
            }

            // Prevent self-referral under any circumstance
            if ((int) $lockedInvitee->referred_by_user_id === (int) $lockedInvitee->id) {
                return;
            }

            $referrer = User::query()->where('id', $lockedInvitee->referred_by_user_id)->lockForUpdate()->first();
            if (! $referrer || $referrer->isSuspended()) {
                return;
            }

            // Daily cap in Asia/Kolkata calendar day prevents fake-account farming
            $tz = config('luckyplay.display_timezone', 'Asia/Kolkata');
            $dayStartUtc = now($tz)->startOfDay()->setTimezone('UTC');
            $dayEndUtc = now($tz)->endOfDay()->setTimezone('UTC');

            $todayRewardCount = CoinTransaction::query()
                ->where('user_id', $referrer->id)
                ->where('idempotency_key', 'like', 'player_ref_reward:%')
                ->whereBetween('created_at', [$dayStartUtc, $dayEndUtc])
                ->count();

            if ($todayRewardCount >= $dailyCap) {
                return;
            }

            $lockedInvitee->forceFill(['referral_rewarded_at' => now()])->save();

            $walletService->credit(
                user: $referrer,
                type: CoinTransaction::TYPE_REGISTRATION_BONUS,
                amount: $bonusCoins,
                idempotencyKey: 'player_ref_reward:'.$lockedInvitee->id,
                referenceType: User::class,
                referenceId: $lockedInvitee->id,
                description: 'Friend Referral Bonus (+'.$bonusCoins.' Coins for '.$lockedInvitee->name.')',
                metadata: [
                    'invitee_id' => $lockedInvitee->id,
                    'invitee_code' => $lockedInvitee->player_referral_code,
                    'trigger' => 'first_play',
                ],
            );

            $notificationService->send(
                user: $referrer,
                type: 'referral_bonus',
                title: 'Friend Referral Bonus Credited!',
                message: "Your invited friend {$lockedInvitee->name} played their first round. +{$bonusCoins} Lucky Coins added!",
                data: ['coins' => $bonusCoins, 'invitee_id' => $lockedInvitee->id],
            );
        });
    }
}
