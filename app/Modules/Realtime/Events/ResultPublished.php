<?php

namespace App\Modules\Realtime\Events;

use App\Modules\Games\Models\GameResult;
use App\Modules\Games\Models\GameRound;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ResultPublished implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $gameSlug,
        public GameRound $round,
        public GameResult $result,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel("game.{$this->gameSlug}")];
    }

    public function broadcastAs(): string
    {
        return 'ResultPublished';
    }

    public function broadcastWith(): array
    {
        return [
            'game_slug' => $this->gameSlug,
            'round_id' => $this->round->id,
            'round_number' => $this->round->round_number,
            'status' => $this->round->status,
            'winning_option_id' => $this->result->game_option_id,
            'result_payload' => $this->result->result_payload,
            'rng_proof_hash' => $this->result->rng_proof_hash,
            'published_at_utc' => $this->result->published_at?->toIso8601ZuluString(),
            'server_time_utc' => now()->toIso8601ZuluString(),
        ];
    }
}
