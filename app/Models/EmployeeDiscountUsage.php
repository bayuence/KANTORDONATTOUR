<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class EmployeeDiscountUsage extends Model
{
    protected $table = 'employee_discount_usages';

    protected $fillable = [
        'employee_discount_id',
        'discount_name',
        'employee_id',
        'employee_name',
        'employee_phone',
        'business_unit',
        'order_ref',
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

    public function employeeDiscount(): BelongsTo
    {
        return $this->belongsTo(EmployeeDiscount::class, 'employee_discount_id');
    }

    private static bool $tableVerified = false;

    public static function ensureTableExists(): void
    {
        if (self::$tableVerified) {
            return;
        }

        EmployeeDiscount::ensureTableExists();

        $cacheKey = 'schema_verified:employee_discount_usages';
        if (config('database.default') === 'kantor_bridge' && Cache::store('file')->get($cacheKey)) {
            self::$tableVerified = true;
            return;
        }

        if (!Schema::hasTable('employee_discount_usages')) {
            Schema::create('employee_discount_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_discount_id')->constrained('employee_discounts')->cascadeOnDelete();
                $table->string('discount_name', 150);
                $table->string('employee_id', 60)->nullable()->index();
                $table->string('employee_name', 150);
                $table->string('employee_phone', 30)->index();
                $table->string('business_unit', 60)->index();
                $table->string('order_ref', 80)->nullable();
                $table->unsignedBigInteger('subtotal')->default(0);
                $table->unsignedBigInteger('discount_amount')->default(0);
                $table->unsignedBigInteger('final_total')->default(0);
                $table->dateTime('used_at');
                $table->timestamps();
            });
        }

        if (config('database.default') === 'kantor_bridge') {
            Cache::store('file')->forever($cacheKey, true);
        }

        self::$tableVerified = true;
    }
}
