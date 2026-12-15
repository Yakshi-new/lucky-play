<?php

namespace App\Console\Commands;

use App\Modules\Games\Services\RoundEngineService;
use Illuminate\Console\Command;

class RoundsTickCommand extends Command
{
    protected $signature = 'luckyplay:rounds-tick';

    protected $description = 'Advance expired 60-second game rounds and open new rounds';

    public function handle(RoundEngineService $engine): int
    {
        $summary = $engine->tickAllGames();
        $this->info("Tick complete: {$summary['settled']} settled, {$summary['opened']} opened.");

        return self::SUCCESS;
    }
}
