<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kantor_reports', function (Blueprint $table) {
            $table->id();
            $table->string('category', 50)->default('kehadiran')->index();
            $table->string('report_type', 80);
            $table->string('title');
            $table->string('period_label', 100)->nullable();
            $table->text('notes')->nullable();
            $table->longText('payload')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->string('reported_by', 100);
            $table->string('received_by', 100)->nullable();
            $table->timestamp('received_at')->nullable();
            $table->text('receipt_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kantor_reports');
    }
};
