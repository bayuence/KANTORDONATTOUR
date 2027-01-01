<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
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
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_discount_usages');
    }
};
