<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_rewards', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('min_transactions')->default(0);
            $table->unsignedBigInteger('min_spent')->default(0);
            $table->string('reward_name', 150);
            $table->string('business_unit', 60)->default('all');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_rewards');
    }
};
