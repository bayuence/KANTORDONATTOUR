<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Voucher extends Model
{
    protected $table = 'vouchers';

    protected $fillable = [
        'code',
        'name',
        'discount_type',
        'discount_value',
        'max_discount',
        'min_purchase',
        'quota',
        'used_count',
        'applicable_unit',
        'starts_at',
        'ends_at',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'integer',
            'max_discount' => 'integer',
            'min_purchase' => 'integer',
            'quota' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    private static bool $tableVerified = false;

    /**
     * Auto-create vouchers table on shared hosting when FTP deploy skips artisan migrate.
     */
    public static function ensureTableExists(): void
    {
        if (self::$tableVerified) {
            return;
        }

        if (!Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 150);
                $table->string('discount_type', 20)->default('percent');
                $table->unsignedBigInteger('discount_value');
                $table->unsignedBigInteger('max_discount')->nullable();
                $table->unsignedBigInteger('min_purchase')->default(0);
                $table->unsignedInteger('quota')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->string('applicable_unit', 50)->default('all');
                $table->dateTime('starts_at');
                $table->dateTime('ends_at');
                $table->boolean('is_active')->default(true);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        self::$tableVerified = true;
    }

    public function runtimeStatus(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }
        if ($this->quota !== null && $this->used_count >= $this->quota) {
            return 'exhausted';
        }

        $now = Carbon::now('Asia/Jakarta');
        $start = Carbon::parse($this->starts_at, 'Asia/Jakarta');
        $end = Carbon::parse($this->ends_at, 'Asia/Jakarta');

        if ($now->lt($start)) {
            return 'scheduled';
        }
        if ($now->gt($end)) {
            return 'expired';
        }

        return 'active';
    }

    public function usages(): HasMany
    {
        return $this->hasMany(VoucherUsage::class, 'voucher_id')->latest('used_at');
    }
}
