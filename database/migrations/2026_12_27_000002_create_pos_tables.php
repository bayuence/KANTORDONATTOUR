<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_outlets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('city');
            $table->text('address')->nullable();
            $table->decimal('daily_target', 15, 2)->default(0);
            $table->decimal('monthly_target', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pos_daily_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pos_outlet_id')->constrained('pos_outlets')->cascadeOnDelete();
            $table->date('sale_date')->index();
            $table->decimal('gross_revenue', 15, 2)->default(0);
            $table->decimal('net_revenue', 15, 2)->default(0);
            $table->unsignedInteger('transaction_count')->default(0);
            $table->decimal('average_basket', 15, 2)->default(0);
            $table->decimal('cash_total', 15, 2)->default(0);
            $table->decimal('non_cash_total', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('source', 32)->default('manual');
            $table->timestamps();

            $table->unique(['pos_outlet_id', 'sale_date']);
        });

        Schema::create('pos_top_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pos_outlet_id')->nullable()->constrained('pos_outlets')->nullOnDelete();
            $table->string('period_month', 7)->index(); // YYYY-MM
            $table->string('product_name');
            $table->string('category')->nullable();
            $table->unsignedInteger('qty_sold')->default(0);
            $table->decimal('revenue', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_top_products');
        Schema::dropIfExists('pos_daily_sales');
        Schema::dropIfExists('pos_outlets');
    }
};
