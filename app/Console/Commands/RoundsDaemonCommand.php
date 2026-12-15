<?php

namespace App\Console\Commands;

use App\Modules\Games\Services\RoundEngineService;
use Illuminate\Console\Command;

class RoundsDaemonCommand extends Command
{
    protected $signature = 'luckyplay:rounds-daemon {--sleep=1 : Polling interval in seconds}';

    protected $description = 'Continuously tick game rounds for precise 60-second transitions';

    public function handle(RoundEngineService $engine): int
    {
        $sleep = max(1, (int) $this->option('sleep'));
        $this->info("LuckyPlay round engine daemon started (interval: {$sleep}s)...");

        while (true) {
            try {
                $summary = $engine->tickAllGames();
                if ($summary['settled'] > 0 || $summary['opened'] > 0) {
                    $this->line(now()->format('H:i:s') . " settled={$summary['settled']} opened={$summary['opened']}");
                }
            } catch (\Throwable $e) {
                $this->error('Round tick error: ' . $e->getMessage());
            }

            sleep($sleep);
        }
    }
}
