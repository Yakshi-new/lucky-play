<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('player_referral_code', 24)->nullable()->unique()->after('referral_code_used');
            $table->foreignId('referred_by_user_id')->nullable()->after('player_referral_code')->constrained('users')->nullOnDelete();
            $table->timestamp('referral_rewarded_at')->nullable()->after('referred_by_user_id');
        });

        Schema::table('referral_attributions', function (Blueprint $table) {
            $table->foreignId('referred_by_user_id')->nullable()->after('admin_user_id')->constrained('users')->nullOnDelete();
        });

        // Backfill unique player referral codes for existing users
        DB::table('users')->whereNull('player_referral_code')->orderBy('id')->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                do {
                    $code = 'PLY'.strtoupper(Str::random(6));
                } while (
                    DB::table('users')->where('player_referral_code', $code)->exists()
                    || DB::table('admin_users')->where('referral_code', $code)->exists()
                );

                DB::table('users')->where('id', $row->id)->update(['player_referral_code' => $code]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('referral_attributions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by_user_id');
            $table->dropColumn(['player_referral_code', 'referral_rewarded_at']);
        });
    }
};
