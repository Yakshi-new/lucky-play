<?php

namespace App\Modules\Realtime\Events;

use App\Modules\Games\Models\GamePrediction;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PredictionConfirmed implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public GamePrediction $prediction,
        public int $newBalance,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel("user.{$this->userId}")];
    }

    public function broadcastAs(): string
    {
        return 'PredictionConfirmed';
    }

    public function broadcastWith(): array
    {
        return [
            'prediction_id' => $this->prediction->id,
            'round_id' => $this->prediction->round_id,
            'game_option_id' => $this->prediction->game_option_id,
            'coins_staked' => $this->prediction->coins_staked,
            'potential_reward' => $this->prediction->potential_reward,
            'status' => $this->prediction->status,
            'balance' => $this->newBalance,
        ];
    }
}
