<?php

namespace App\Modules\Games\Contracts;

use App\Modules\Games\Models\GameOption;
use App\Modules\Games\Models\GameRound;

interface ResultGeneratorInterface
{
    /**
     * @return array{option: GameOption, rng_proof_hash: string, is_test_override: bool, payload: array}
     */
    public function generate(GameRound $round): array;
}
