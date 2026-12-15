<?php

namespace App\Modules\Realtime\Events;

use App\Modules\Games\Models\GameRound;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RoundOpened implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $gameSlug,
        public GameRound $round,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel("game.{$this->gameSlug}")];
    }

    public function broadcastAs(): string
    {
        return 'RoundOpened';
    }

    public function broadcastWith(): array
    {
        return [
            'game_slug' => $this->gameSlug,
            'round_id' => $this->round->id,
            'round_number' => $this->round->round_number,
            'status' => $this->round->status,
            'starts_at_utc' => $this->round->starts_at->toIso8601ZuluString(),
            'locks_at_utc' => $this->round->locks_at->toIso8601ZuluString(),
            'server_time_utc' => now()->toIso8601ZuluString(),
            'duration_seconds' => (int) max(0, round($this->round->starts_at->diffInSeconds($this->round->locks_at))),
        ];
    }
}
