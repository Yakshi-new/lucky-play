<?php

namespace App\Modules\Realtime\Events;

use App\Modules\Wallet\Models\CoinTransaction;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WalletUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public int $balance,
        public CoinTransaction $transaction,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("user.{$this->userId}")];
    }

    public function broadcastAs(): string
    {
        return 'WalletUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'user_id' => $this->userId,
            'balance' => $this->balance,
            'transaction' => [
                'uuid' => $this->transaction->uuid,
                'type' => $this->transaction->type,
                'amount' => $this->transaction->amount,
                'balance_after' => $this->transaction->balance_after,
                'description' => $this->transaction->description,
                'created_at_utc' => $this->transaction->created_at?->toIso8601ZuluString(),
            ],
        ];
    }
}
