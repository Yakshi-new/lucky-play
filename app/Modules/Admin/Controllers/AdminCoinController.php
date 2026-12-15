<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Admin\Models\SystemSetting;
use App\Modules\Admin\Services\AdminAuditService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Wallet\Exceptions\InsufficientBalanceException;
use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCoinController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type');
        $userId = $request->query('user_id');

        $transactions = CoinTransaction::query()
            ->with('user:id,name,email,account_type')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $settings = SystemSetting::query()
            ->whereIn('key', ['guest_initial_coins', 'registration_bonus_coins', 'daily_reward_coins'])
            ->get()
            ->keyBy('key');

        return view('admin.coins.index', compact('transactions', 'settings', 'type', 'userId'));
    }

    public function adjust(
        Request $request,
        WalletService $walletService,
        NotificationService $notificationService,
        AdminAuditService $audit,
    ): RedirectResponse {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'action_type' => ['required', 'in:issue,revoke'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $user = User::query()->findOrFail($validated['user_id']);
        $idempotencyKey = 'admin_adj:' . Str::uuid();
        $amount = (int) $validated['amount'];

        try {
            if ($validated['action_type'] === 'issue') {
                $tx = $walletService->credit(
                    user: $user,
                    type: CoinTransaction::TYPE_ADMIN_ADJUSTMENT,
                    amount: $amount,
                    idempotencyKey: $idempotencyKey,
                    description: 'Promotional Lucky Coins: ' . $validated['reason'],
                    metadata: ['admin_id' => Auth::guard('admin')->id()],
                );

                $notificationService->send(
                    $user,
                    'promo_coins',
                    'Promotional Lucky Coins Added!',
                    "You received {$amount} promotional Lucky Coins ({$validated['reason']}).",
                    ['coins' => $amount]
                );
            } else {
                $tx = $walletService->debit(
                    user: $user,
                    type: CoinTransaction::TYPE_ADMIN_ADJUSTMENT,
                    amount: $amount,
                    idempotencyKey: $idempotencyKey,
                    description: 'Promotional Lucky Coins Revoked: ' . $validated['reason'],
                    metadata: ['admin_id' => Auth::guard('admin')->id()],
                );
            }
        } catch (InsufficientBalanceException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        $audit->log(
            Auth::guard('admin')->user(),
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
            'daily_reward_coins' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $admin = Auth::guard('admin')->user();
        foreach ($validated as $key => $val) {
            $setting = SystemSetting::query()->where('key', $key)->first();
            $before = $setting?->value;
            SystemSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => (string) $val,
                    'value_type' => 'int',
                    'group' => 'coins',
                    'updated_by_admin_id' => $admin?->id,
                ]
            );
            $audit->log($admin, "settings.{$key}", SystemSetting::class, $setting?->id, ['value' => $before], ['value' => (string) $val], $request);
        }

        return back()->with('success', 'Coin reward settings updated.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $type = $request->query('type');
        $filename = 'luckyplay_transactions_' . now()->setTimezone('Asia/Kolkata')->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($type): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'UUID', 'User ID', 'Type', 'Amount', 'Balance Before', 'Balance After', 'Description', 'Created At (IST)']);

            CoinTransaction::query()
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
