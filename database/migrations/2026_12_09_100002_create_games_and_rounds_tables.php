<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('logo_path')->nullable();
            $table->boolean('is_enabled')->default(true)->index();
            $table->boolean('is_coming_soon')->default(false);
            $table->boolean('is_paused')->default(false);
            $table->unsignedInteger('round_duration_seconds')->default(60);
            $table->unsignedBigInteger('min_coins')->default(10);
            $table->unsignedBigInteger('max_coins')->default(5000);
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('rules_json')->nullable();
            $table->timestamps();
        });

        Schema::create('game_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->string('option_key', 64);
            $table->string('label', 100);
            $table->string('color_hex', 16)->nullable();
            $table->unsignedInteger('multiplier_bp')->default(200); // 200 = 2.00x
            $table->unsignedInteger('weight')->default(100);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['game_id', 'option_key']);
            $table->index(['game_id', 'is_active', 'sort_order']);
        });

        Schema::create('game_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained('games')->cascadeOnDelete();
            $table->unsignedBigInteger('round_number');
            $table->string('status', 32)->default('scheduled'); // scheduled|open|locked|result_generated|published|cancelled
            $table->timestamp('starts_at');
            $table->timestamp('locks_at');
            $table->timestamp('result_generated_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->unsignedInteger('total_predictions')->default(0);
            $table->unsignedBigInteger('total_coins_staked')->default(0);
            $table->unsignedBigInteger('total_coins_rewarded')->default(0);
            $table->timestamps();

            $table->unique(['game_id', 'round_number']);
            $table->index(['game_id', 'status', 'locks_at']);
            $table->index(['status', 'locks_at']);
        });

        Schema::create('game_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_id')->constrained('game_rounds')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('game_option_id')->constrained('game_options')->restrictOnDelete();
            $table->unsignedBigInteger('coins_staked');
            $table->unsignedInteger('multiplier_bp_snapshot');
            $table->unsignedBigInteger('potential_reward');
            $table->unsignedBigInteger('coins_won')->default(0);
            $table->string('status', 24)->default('pending'); // pending|won|lost|refunded
            $table->string('idempotency_key', 128)->unique();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['round_id', 'status']);
        });

        Schema::create('game_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('round_id')->unique()->constrained('game_rounds')->cascadeOnDelete();
            $table->foreignId('game_option_id')->constrained('game_options')->restrictOnDelete();
            $table->json('result_payload');
            $table->string('rng_proof_hash', 64);
            $table->boolean('is_test_override')->default(false);
            $table->timestamp('generated_at');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_results');
        Schema::dropIfExists('game_predictions');
        Schema::dropIfExists('game_rounds');
        Schema::dropIfExists('game_options');
        Schema::dropIfExists('games');
    }
};
