<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class VoucherUsage extends Model
{
    protected $table = 'voucher_usages';

    protected $fillable = [
        'voucher_id',
        'voucher_code',
        'business_unit',
        'order_ref',
        'customer_name',
        'member_phone',
        'subtotal',
        'discount_amount',
        'final_total',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'final_total' => 'integer',
            'used_at' => 'datetime',
        ];
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }

    private static bool $tableVerified = false;

    public static function ensureTableExists(): void
    {
        if (self::$tableVerified) {
            return;
        }

        Voucher::ensureTableExists();

        if (!Schema::hasTable('voucher_usages')) {
            Schema::create('voucher_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
                $table->string('voucher_code', 50)->index();
                $table->string('business_unit', 60)->index();
                $table->string('order_ref', 80)->nullable();
                $table->string('customer_name', 150)->nullable();
                $table->string('member_phone', 30)->nullable();
                $table->unsignedBigInteger('subtotal')->default(0);
                $table->unsignedBigInteger('discount_amount')->default(0);
                $table->unsignedBigInteger('final_total')->default(0);
                $table->dateTime('used_at');
                $table->timestamps();
            });
        }

        self::$tableVerified = true;
    }
}
