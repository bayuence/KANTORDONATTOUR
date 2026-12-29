<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MemberReward extends Model
{
    protected $table = 'member_rewards';

    protected $fillable = [
        'min_transactions',
        'min_spent',
        'reward_name',
        'reward_items',
        'business_unit',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_transactions' => 'integer',
            'min_spent' => 'integer',
            'reward_items' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function rewardItemsList(): array
    {
        if (is_array($this->reward_items) && count($this->reward_items) > 0) {
            return array_values(array_filter(array_map('trim', $this->reward_items), fn ($v) => $v !== ''));
        }

        return filled($this->reward_name) ? [trim($this->reward_name)] : [];
    }

    private static bool $tableVerified = false;

    public static function ensureTableExists(): void
    {
        if (self::$tableVerified) {
            return;
        }

        if (!Schema::hasTable('member_rewards')) {
            Schema::create('member_rewards', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('min_transactions')->default(0);
                $table->unsignedBigInteger('min_spent')->default(0);
                $table->string('reward_name', 150);
                $table->json('reward_items')->nullable();
                $table->string('business_unit', 60)->default('all');
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        } elseif (!Schema::hasColumn('member_rewards', 'reward_items')) {
            Schema::table('member_rewards', function (Blueprint $table) {
                $table->json('reward_items')->nullable()->after('reward_name');
            });
        }

        self::$tableVerified = true;
    }
}
