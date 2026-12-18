<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 64)->unique();
            $table->string('description')->nullable();
            $table->string('price_label', 64)->nullable();
            $table->unsignedInteger('duration_days')->nullable();
            $table->unsignedInteger('max_players')->default(250);
            $table->unsignedBigInteger('coin_quota')->default(50000);
            $table->json('allowed_game_slugs')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('admin_users', function (Blueprint $table) {
            $table->boolean('is_root_super_admin')->default(false)->after('admin_role_id');
            $table->string('referral_code', 24)->nullable()->unique()->after('is_root_super_admin');
            $table->string('brand_name', 100)->nullable()->after('referral_code');
            $table->foreignId('admin_plan_id')->nullable()->after('brand_name')->constrained('admin_plans')->nullOnDelete();
            $table->timestamp('plan_started_at')->nullable()->after('admin_plan_id');
            $table->timestamp('plan_expires_at')->nullable()->after('plan_started_at');
            $table->string('plan_status', 24)->default('active')->after('plan_expires_at');
            $table->unsignedBigInteger('coin_pool_balance')->default(0)->after('plan_status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 24)->nullable()->unique()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->string('auth_method', 16)->default('email')->after('account_type');
            $table->foreignId('admin_user_id')->nullable()->after('auth_method')->constrained('admin_users')->nullOnDelete();
            $table->string('referral_code_used', 24)->nullable()->index()->after('admin_user_id');
        });

        Schema::create('referral_attributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_user_id')->constrained('admin_users')->cascadeOnDelete();
            $table->string('referral_code', 24)->index();
            $table->string('ip_hash', 64)->index();
            $table->string('user_agent_hash', 64)->nullable();
            $table->timestamp('clicked_at');
            $table->timestamp('expires_at')->index();
            $table->foreignId('claimed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_attributions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_user_id');
            $table->dropColumn(['phone', 'phone_verified_at', 'auth_method', 'referral_code_used']);
        });

        Schema::table('admin_users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admin_plan_id');
            $table->dropColumn([
                'is_root_super_admin',
                'referral_code',
                'brand_name',
                'plan_started_at',
                'plan_expires_at',
                'plan_status',
                'coin_pool_balance',
            ]);
        });

        Schema::dropIfExists('admin_plans');
    }
};
