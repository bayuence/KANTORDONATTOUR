<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('member_rewards') && !Schema::hasColumn('member_rewards', 'reward_items')) {
            Schema::table('member_rewards', function (Blueprint $table) {
                $table->json('reward_items')->nullable()->after('reward_name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('member_rewards') && Schema::hasColumn('member_rewards', 'reward_items')) {
            Schema::table('member_rewards', function (Blueprint $table) {
                $table->dropColumn('reward_items');
            });
        }
    }
};
