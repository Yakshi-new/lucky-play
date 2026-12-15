<?php

namespace App\Modules\Games\Services;

use App\Modules\Games\Contracts\ResultGeneratorInterface;
use App\Modules\Games\Models\GameOption;
use App\Modules\Games\Models\GameRound;
use RuntimeException;

class CsprngResultGenerator implements ResultGeneratorInterface
{
    public function generate(GameRound $round): array
    {
        $options = GameOption::query()
            ->where('game_id', $round->game_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        if ($options->isEmpty()) {
            throw new RuntimeException("No active options configured for game #{$round->game_id}.");
        }

        $totalWeight = (int) $options->sum(fn (GameOption $opt) => max(1, (int) $opt->weight));
        $roll = random_int(1, $totalWeight);

        $cumulative = 0;
        $selected = $options->first();
        foreach ($options as $option) {
            $cumulative += max(1, (int) $option->weight);
            if ($roll <= $cumulative) {
                $selected = $option;
                break;
            }
        }

        $entropy = bin2hex(random_bytes(16));
        $proofInput = implode('|', [
            $round->id,
            $round->game_id,
            $round->round_number,
            $selected->id,
            $selected->option_key,
            $roll,
            $totalWeight,
            $entropy,
            now()->toIso8601ZuluString(),
        ]);

        return [
            'option' => $selected,
            'rng_proof_hash' => hash('sha256', $proofInput),
            'is_test_override' => false,
            'payload' => [
                'option_id' => $selected->id,
                'option_key' => $selected->option_key,
                'label' => $selected->label,
                'color_hex' => $selected->color_hex,
                'multiplier' => $selected->multiplierDecimal(),
            ],
        ];
    }
}
