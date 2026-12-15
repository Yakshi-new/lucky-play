<?php

namespace Database\Seeders;

use App\Modules\Games\Models\Game;
use App\Modules\Games\Models\GameOption;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    public function run(): void
    {
        $games = [
            [
                'slug' => 'color_prediction',
                'name' => 'Color Prediction',
                'description' => 'Predict the winning color (Red, Green, or Violet) in every 60-second round.',
                'logo_path' => '/images/games/color_prediction.png',
                'is_enabled' => true,
                'is_coming_soon' => false,
                'is_paused' => false,
                'round_duration_seconds' => 60,
                'min_coins' => 10,
                'max_coins' => 5000,
                'sort_order' => 1,
                'rules_json' => [
                    'presets' => [10, 50, 100, 250, 500],
                    'how_to_play' => 'Select Red, Green, or Violet and choose your Lucky Coins entry before the 60s timer locks.',
                ],
                'options' => [
                    ['option_key' => 'red', 'label' => 'Red', 'color_hex' => '#EF4444', 'multiplier_bp' => 200, 'weight' => 45, 'sort_order' => 1],
                    ['option_key' => 'green', 'label' => 'Green', 'color_hex' => '#10B981', 'multiplier_bp' => 200, 'weight' => 45, 'sort_order' => 2],
                    ['option_key' => 'violet', 'label' => 'Violet', 'color_hex' => '#8B5CF6', 'multiplier_bp' => 450, 'weight' => 10, 'sort_order' => 3],
                ],
            ],
            [
                'slug' => 'lion_vs_elephant',
                'name' => 'Lion vs Elephant',
                'description' => 'Back the Lion or the Elephant in a head-to-head virtual coin arena every 60 seconds.',
                'logo_path' => '/images/games/lion_elephant.png',
                'is_enabled' => true,
                'is_coming_soon' => false,
                'is_paused' => false,
                'round_duration_seconds' => 60,
                'min_coins' => 10,
                'max_coins' => 5000,
                'sort_order' => 2,
                'rules_json' => [
                    'presets' => [10, 50, 100, 250, 500],
                    'how_to_play' => 'Pick Lion or Elephant before lock time. Matching side rewards 2x Lucky Coins!',
                ],
                'options' => [
                    ['option_key' => 'lion', 'label' => 'Lion', 'color_hex' => '#F59E0B', 'multiplier_bp' => 200, 'weight' => 50, 'sort_order' => 1],
                    ['option_key' => 'elephant', 'label' => 'Elephant', 'color_hex' => '#3B82F6', 'multiplier_bp' => 200, 'weight' => 50, 'sort_order' => 2],
                ],
            ],
            [
                'slug' => 'lucky_wheel',
                'name' => 'Lucky Wheel',
                'description' => 'Spin the vibrant 8-segment Lucky Wheel with admin-configurable segments and multipliers.',
                'logo_path' => '/images/games/lucky_wheel.png',
                'is_enabled' => true,
                'is_coming_soon' => false,
                'is_paused' => false,
                'round_duration_seconds' => 60,
                'min_coins' => 10,
                'max_coins' => 5000,
                'sort_order' => 3,
                'rules_json' => [
                    'presets' => [10, 50, 100, 250, 500],
                    'how_to_play' => 'Choose a wheel segment before the 60s countdown ends and watch the wheel land on the official segment.',
                ],
                'options' => [
                    ['option_key' => 'seg_gold_5x', 'label' => '5x Gold', 'color_hex' => '#F59E0B', 'multiplier_bp' => 500, 'weight' => 5, 'sort_order' => 1],
                    ['option_key' => 'seg_ruby_2x', 'label' => '2x Ruby', 'color_hex' => '#EF4444', 'multiplier_bp' => 200, 'weight' => 20, 'sort_order' => 2],
                    ['option_key' => 'seg_emerald_3x', 'label' => '3x Emerald', 'color_hex' => '#10B981', 'multiplier_bp' => 300, 'weight' => 12, 'sort_order' => 3],
                    ['option_key' => 'seg_sapphire_15x', 'label' => '1.5x Sapphire', 'color_hex' => '#3B82F6', 'multiplier_bp' => 150, 'weight' => 25, 'sort_order' => 4],
                    ['option_key' => 'seg_amethyst_4x', 'label' => '4x Amethyst', 'color_hex' => '#8B5CF6', 'multiplier_bp' => 400, 'weight' => 8, 'sort_order' => 5],
                    ['option_key' => 'seg_coral_2x', 'label' => '2x Coral', 'color_hex' => '#F97316', 'multiplier_bp' => 200, 'weight' => 15, 'sort_order' => 6],
                    ['option_key' => 'seg_teal_25x', 'label' => '2.5x Teal', 'color_hex' => '#14B8A6', 'multiplier_bp' => 250, 'weight' => 10, 'sort_order' => 7],
                    ['option_key' => 'seg_diamond_8x', 'label' => '8x Diamond', 'color_hex' => '#EC4899', 'multiplier_bp' => 800, 'weight' => 5, 'sort_order' => 8],
                ],
            ],
            [
                'slug' => 'lucky_number',
                'name' => 'Lucky Number',
                'description' => 'Pick any digit from 0 to 9. Every 60 seconds one official winning digit is drawn!',
                'logo_path' => '/images/games/lucky_number.png',
                'is_enabled' => true,
                'is_coming_soon' => false,
                'is_paused' => false,
                'round_duration_seconds' => 60,
                'min_coins' => 10,
                'max_coins' => 5000,
                'sort_order' => 4,
                'rules_json' => [
                    'presets' => [10, 50, 100, 250, 500],
                    'how_to_play' => 'Pick one or more digits from 0 to 9 before the round locks. Exact match pays 9x!',
                ],
                'options' => collect(range(0, 9))->map(fn (int $n) => [
                    'option_key' => (string) $n,
                    'label' => (string) $n,
                    'color_hex' => ['#EF4444', '#10B981', '#3B82F6', '#F59E0B', '#8B5CF6', '#EC4899', '#14B8A6', '#F97316', '#6366F1', '#84CC16'][$n],
                    'multiplier_bp' => 900,
                    'weight' => 10,
                    'sort_order' => $n + 1,
                ])->all(),
            ],
            [
                'slug' => 'coming_soon',
                'name' => 'Coming Soon',
                'description' => 'New virtual coin entertainment experience launching soon on LuckyPlay!',
                'logo_path' => '/images/games/coming_soon.png',
                'is_enabled' => false,
                'is_coming_soon' => true,
                'is_paused' => false,
                'round_duration_seconds' => 60,
                'min_coins' => 10,
                'max_coins' => 5000,
                'sort_order' => 5,
                'rules_json' => [],
                'options' => [],
            ],
        ];

        foreach ($games as $gameData) {
            $options = $gameData['options'];
            unset($gameData['options']);

            $game = Game::query()->updateOrCreate(
                ['slug' => $gameData['slug']],
                $gameData
            );

            foreach ($options as $option) {
                GameOption::query()->updateOrCreate(
                    ['game_id' => $game->id, 'option_key' => $option['option_key']],
                    array_merge($option, ['game_id' => $game->id, 'is_active' => true])
                );
            }
        }
    }
}
