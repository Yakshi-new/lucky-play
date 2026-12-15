<?php

namespace App\Modules\Notifications\Services;

use App\Models\User;
use App\Modules\Notifications\Models\PlayerNotification;
use App\Modules\Realtime\Events\NotificationReceived;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function send(User $user, string $type, string $title, string $message, array $data = []): PlayerNotification
    {
        $notification = PlayerNotification::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ]);

        DB::afterCommit(function () use ($user, $notification): void {
            event(new NotificationReceived($user->id, $notification));
        });

        return $notification;
    }
}
