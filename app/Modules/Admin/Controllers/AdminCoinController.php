<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Admin\Models\AdminUser;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Admin\Services\AdminAuditService;
use App\Modules\Admin\Support\OperatorContext;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Wallet\Exceptions\InsufficientBalanceException;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCoinController extends Controller
{
    public function index(Request $request): View
    {
        $admin = OperatorContext::current();
        $isSuper = OperatorContext::isSuperUser();
        $type = $request->query('type');
        $userId = $request->query('user_id');

        $transactions = CoinTransaction::query()
            ->with('user:id,name,email,phone,account_type,admin_user_id')
            ->when(! $isSuper, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('admin_user_id', $admin->id)))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $settings = SystemSetting::query()
            ->whereIn('key', [
                'guest_initial_coins',
                'registration_bonus_coins',
                'join_bonus_coins',
                'daily_reward_coins',
                'player_referral_enabled',
                'player_referral_bonus_coins',
                'player_referral_daily_cap',
            ])
            ->get()
            ->keyBy('key');

        $myPlayers = User::query()
            ->when(! $isSuper, fn ($q) => $q->where('admin_user_id', $admin->id))
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'name', 'phone', 'email']);

        return view('admin.coins.index', compact('transactions', 'settings', 'type', 'userId', 'admin', 'isSuper', 'myPlayers'));
    }

    public function adjust(
        Request $request,
        WalletService $walletService,
        NotificationService $notificationService,
        AdminAuditService $audit,
    ): RedirectResponse {
        $admin = OperatorContext::current();
        $isSuper = OperatorContext::isSuperUser();

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'action_type' => ['required', 'in:issue,revoke'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $user = User::query()->findOrFail($validated['user_id']);
        abort_if(! $isSuper && (int) $user->admin_user_id !== (int) $admin->id, 403, 'You can only manage coins for your own players.');

        $idempotencyKey = 'admin_adj:'.Str::uuid();
        $amount = (int) $validated['amount'];

        try {
            $tx = DB::transaction(function () use ($admin, $isSuper, $user, $validated, $amount, $idempotencyKey, $walletService) {
                $lockedAdmin = null;
                if (! $isSuper) {
                    $lockedAdmin = AdminUser::query()->where('id', $admin->id)->lockForUpdate()->firstOrFail();
                    if (! $lockedAdmin->isPlanActive()) {
                        throw new \RuntimeException('Your Admin plan is currently expired or suspended.');
                    }
                    if ($validated['action_type'] === 'issue' && $lockedAdmin->coin_pool_balance < $amount) {
                        throw new \RuntimeException("Insufficient Admin coin pool balance ({$lockedAdmin->coin_pool_balance} coins left).");
                    }
                }

                if ($validated['action_type'] === 'issue') {
                    if ($lockedAdmin) {
                        $lockedAdmin->decrement('coin_pool_balance', $amount);
                    }

                    return $walletService->credit(
                        user: $user,
                        type: CoinTransaction::TYPE_ADMIN_ADJUSTMENT,
                        amount: $amount,
                        idempotencyKey: $idempotencyKey,
                        description: 'Admin Allocation: '.$validated['reason'],
                        metadata: $isSuper ? ['operator' => 'super_admin'] : ['admin_id' => $admin->id],
                    );
                }

                $debitedTx = $walletService->debit(
                    user: $user,
                    type: CoinTransaction::TYPE_ADMIN_ADJUSTMENT,
                    amount: $amount,
                    idempotencyKey: $idempotencyKey,
                    description: 'Admin Revocation: '.$validated['reason'],
                    metadata: $isSuper ? ['operator' => 'super_admin'] : ['admin_id' => $admin->id],
                );

                if ($lockedAdmin) {
                    $lockedAdmin->increment('coin_pool_balance', $amount);
                }

                return $debitedTx;
            });

            if ($validated['action_type'] === 'issue') {
                $notificationService->send(
                    $user,
                    'promo_coins',
                    'Lucky Coins Added by Admin!',
                    "You received {$amount} Lucky Coins ({$validated['reason']}).",
                    ['coins' => $amount]
                );
            }
        } catch (InsufficientBalanceException|\RuntimeException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        $audit->log(
            $admin,
            "coins.{$validated['action_type']}",
            User::class,
            $user->id,
            ['balance_before' => $tx->balance_before],
            ['balance_after' => $tx->balance_after, 'amount' => $tx->amount, 'reason' => $validated['reason']],
            $request
        );

        return back()->with('success', 'Wallet adjustment recorded successfully.');
    }

    public function updateBonuses(Request $request, AdminAuditService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'guest_initial_coins' => ['required', 'integer', 'min:0', 'max:100000'],
            'registration_bonus_coins' => ['required', 'integer', 'min:0', 'max:100000'],
            'join_bonus_coins' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'daily_reward_coins' => ['required', 'integer', 'min:0', 'max:100000'],
            'player_referral_enabled' => ['nullable', 'boolean'],
            'player_referral_bonus_coins' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'player_referral_daily_cap' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $operator = OperatorContext::current();
        $partnerAdminId = OperatorContext::partnerAdminId();

        $updates = [
            'guest_initial_coins' => ['value' => (string) $validated['guest_initial_coins'], 'type' => 'int', 'group' => 'coins'],
            'registration_bonus_coins' => ['value' => (string) $validated['registration_bonus_coins'], 'type' => 'int', 'group' => 'coins'],
            'daily_reward_coins' => ['value' => (string) $validated['daily_reward_coins'], 'type' => 'int', 'group' => 'coins'],
        ];

        if (array_key_exists('join_bonus_coins', $validated) && $validated['join_bonus_coins'] !== null) {
            $updates['join_bonus_coins'] = ['value' => (string) $validated['join_bonus_coins'], 'type' => 'int', 'group' => 'coins'];
        }
        if ($request->has('player_referral_form')) {
            $updates['player_referral_enabled'] = ['value' => $request->boolean('player_referral_enabled') ? 'true' : 'false', 'type' => 'bool', 'group' => 'referrals'];
        }
        if (array_key_exists('player_referral_bonus_coins', $validated) && $validated['player_referral_bonus_coins'] !== null) {
            $updates['player_referral_bonus_coins'] = ['value' => (string) $validated['player_referral_bonus_coins'], 'type' => 'int', 'group' => 'referrals'];
        }
        if (array_key_exists('player_referral_daily_cap', $validated) && $validated['player_referral_daily_cap'] !== null) {
            $updates['player_referral_daily_cap'] = ['value' => (string) $validated['player_referral_daily_cap'], 'type' => 'int', 'group' => 'referrals'];
        }

        foreach ($updates as $key => $meta) {
            $setting = SystemSetting::query()->where('key', $key)->first();
            $before = $setting?->value;
            SystemSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $meta['value'],
                    'value_type' => $meta['type'],
                    'group' => $meta['group'],
                    'updated_by_admin_id' => $partnerAdminId,
                ]
            );
            $audit->log($operator, "settings.{$key}", SystemSetting::class, $setting?->id, ['value' => $before], ['value' => $meta['value']], $request);
        }

        return back()->with('success', 'Coin settings updated.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $admin = OperatorContext::current();
        $isSuper = OperatorContext::isSuperUser();
        $type = $request->query('type');
        $filename = 'luckyplay_transactions_'.now()->setTimezone('Asia/Kolkata')->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($type, $isSuper, $admin): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'UUID', 'User ID', 'Type', 'Amount', 'Balance Before', 'Balance After', 'Description', 'Created At (IST)']);

            CoinTransaction::query()
                ->when(! $isSuper, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('admin_user_id', $admin->id)))
                ->when($type, fn ($q) => $q->where('type', $type))
                ->orderBy('id')
                ->chunk(500, function ($rows) use ($handle): void {
                    foreach ($rows as $row) {
                        fputcsv($handle, [
                            $row->id,
                            $row->uuid,
                            $row->user_id,
                            $row->type,
                            $row->amount,
                            $row->balance_before,
                            $row->balance_after,
                            $row->description,
                            $row->created_at?->setTimezone('Asia/Kolkata')->toDateTimeString(),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
