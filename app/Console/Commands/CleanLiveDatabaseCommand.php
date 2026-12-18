<?php

namespace App\Console\Commands;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CleanLiveDatabaseCommand extends Command
{
    protected $signature = 'luckyplay:clean-db {--force : Required confirmation to purge all player, admin, and round data}';

    protected $description = 'Purge all local/demo runtime data and re-seed only games, settings, RBAC plans, and the configured Super Admin';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->error('Refusing to wipe database without --force.');

            return self::FAILURE;
        }

        $superEmail = trim((string) (env('LUCKYPLAY_SUPER_ADMIN_EMAIL') ?: env('LUCKYPLAY_ADMIN_EMAIL') ?: ''));
        $superPass = (string) (env('LUCKYPLAY_SUPER_ADMIN_PASSWORD') ?: env('LUCKYPLAY_ADMIN_PASSWORD') ?: '');

        if ($superEmail === '' || $superPass === '') {
            $this->error('LUCKYPLAY_SUPER_ADMIN_EMAIL and LUCKYPLAY_SUPER_ADMIN_PASSWORD must be set before cleaning the database.');

            return self::FAILURE;
        }

        $tablesToPurge = [
            'referral_attributions',
            'game_predictions',
            'game_results',
            'game_rounds',
            'coin_transactions',
            'coin_wallets',
            'daily_rewards',
            'notifications',
            'email_otps',
            'guest_accounts',
            'user_profiles',
            'personal_access_tokens',
            'password_reset_tokens',
            'users',
            'admin_activity_logs',
            'super_admin_activity_logs',
            'admin_users',
            'super_admins',
            'system_settings',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
        ];

        Schema::disableForeignKeyConstraints();
        try {
            foreach ($tablesToPurge as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        $this->info('Database cleaned. Only base games/settings/RBAC plans and the configured Super Admin remain.');

        return self::SUCCESS;
    }
}
