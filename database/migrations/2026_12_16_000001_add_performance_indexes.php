<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_rounds', function (Blueprint $table): void {
            $table->index(['status', 'published_at'], 'gr_status_published_idx');
            $table->index(['game_id', 'status', 'round_number'], 'gr_game_status_round_idx');
        });

        Schema::table('game_predictions', function (Blueprint $table): void {
            $table->index(['user_id', 'status', 'id'], 'gp_user_status_id_idx');
            $table->index(['created_at'], 'gp_created_at_idx');
        });

        Schema::table('coin_transactions', function (Blueprint $table): void {
            $table->index(['user_id', 'type', 'id'], 'ct_user_type_id_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index(['status', 'account_type'], 'users_status_type_idx');
        });
    }

    public function down(): void
    {
        Schema::table('game_rounds', function (Blueprint $table): void {
            $table->dropIndex('gr_status_published_idx');
            $table->dropIndex('gr_game_status_round_idx');
        });

        Schema::table('game_predictions', function (Blueprint $table): void {
            $table->dropIndex('gp_user_status_id_idx');
            $table->dropIndex('gp_created_at_idx');
        });

        Schema::table('coin_transactions', function (Blueprint $table): void {
            $table->dropIndex('ct_user_type_id_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_status_type_idx');
        });
    }
};
