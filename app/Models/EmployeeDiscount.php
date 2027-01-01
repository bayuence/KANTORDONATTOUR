<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class EmployeeDiscount extends Model
{
    protected $table = 'employee_discounts';

    protected $fillable = [
        'name',
        'discount_type',
        'discount_value',
        'max_discount',
        'min_purchase',
        'monthly_limit',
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
            'monthly_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function usages(): HasMany
    {
        return $this->hasMany(EmployeeDiscountUsage::class, 'employee_discount_id')->latest('used_at');
    }

    public function runtimeStatus(): string
    {
        if (!$this->is_active) {
            return 'inactive';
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

    private static bool $tableVerified = false;

    public static function ensureTableExists(): void
    {
        if (self::$tableVerified) {
            return;
        }

        $cacheKey = 'schema_verified:employee_discounts';
        if (config('database.default') === 'kantor_bridge' && Cache::store('file')->get($cacheKey)) {
            self::$tableVerified = true;
            return;
        }

        if (!Schema::hasTable('employee_discounts')) {
            Schema::create('employee_discounts', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('discount_type', 20)->default('percent');
                $table->unsignedBigInteger('discount_value');
                $table->unsignedBigInteger('max_discount')->nullable();
                $table->unsignedBigInteger('min_purchase')->default(0);
                $table->unsignedInteger('monthly_limit')->nullable();
                $table->string('applicable_unit', 50)->default('all');
                $table->dateTime('starts_at');
                $table->dateTime('ends_at');
                $table->boolean('is_active')->default(true);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (config('database.default') === 'kantor_bridge') {
            Cache::store('file')->forever($cacheKey, true);
        }

        self::$tableVerified = true;
    }
}
