<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('business_unit', 60)->index(); // donattour | serba-baking | ayam-goreng-bawang-putih
            $table->string('order_ref', 80)->nullable();
            $table->unsignedBigInteger('amount')->default(0);
            $table->unsignedInteger('points_earned')->default(0);
            $table->string('notes', 300)->nullable();
            $table->dateTime('transacted_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_transactions');
    }
};
