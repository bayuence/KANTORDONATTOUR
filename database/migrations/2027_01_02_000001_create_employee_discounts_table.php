<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_discounts');
    }
};
