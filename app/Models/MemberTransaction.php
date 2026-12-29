<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MemberTransaction extends Model
{
    protected $table = 'member_transactions';

    protected $fillable = [
        'member_id',
        'business_unit',
        'order_ref',
        'amount',
        'points_earned',
        'notes',
        'transacted_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'points_earned' => 'integer',
            'transacted_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    private static bool $tableVerified = false;

    public static function ensureTableExists(): void
    {
        if (self::$tableVerified) {
            return;
        }

        Member::ensureTableExists();

        if (!Schema::hasTable('member_transactions')) {
            Schema::create('member_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $table->string('business_unit', 60)->index();
                $table->string('order_ref', 80)->nullable();
                $table->unsignedBigInteger('amount')->default(0);
                $table->unsignedInteger('points_earned')->default(0);
                $table->string('notes', 300)->nullable();
                $table->dateTime('transacted_at');
                $table->timestamps();
            });
        }

        self::$tableVerified = true;
    }
}
