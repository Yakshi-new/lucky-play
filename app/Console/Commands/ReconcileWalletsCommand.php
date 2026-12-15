<?php

namespace App\Console\Commands;

use App\Modules\Wallet\Models\CoinTransaction;
use App\Modules\Wallet\Models\CoinWallet;
use Illuminate\Console\Command;

class ReconcileWalletsCommand extends Command
{
    protected $signature = 'luckyplay:reconcile-wallets';

    protected $description = 'Verify every coin wallet balance matches the immutable coin_transactions ledger sum';

    public function handle(): int
    {
        $mismatches = 0;
        $checked = 0;

        CoinWallet::query()->chunkById(200, function ($wallets) use (&$mismatches, &$checked): void {
            foreach ($wallets as $wallet) {
                $checked++;
                $ledgerSum = (int) CoinTransaction::query()
                    ->where('wallet_id', $wallet->id)
                    ->sum('amount');

                if ($ledgerSum !== (int) $wallet->balance) {
                    $mismatches++;
                    $this->error("Mismatch for wallet #{$wallet->id} (user #{$wallet->user_id}): wallet={$wallet->balance}, ledger={$ledgerSum}");
                }
            }
        });

        if ($mismatches > 0) {
            $this->error("Reconciliation finished: {$checked} checked, {$mismatches} mismatches found.");

            return self::FAILURE;
        }

        $this->info("Reconciliation passed: all {$checked} wallets match the immutable ledger.");

        return self::SUCCESS;
    }
}
