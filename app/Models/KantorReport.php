<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class KantorReport extends Model
{
    protected $table = 'kantor_reports';

    protected $fillable = [
        'category',
        'report_type',
        'title',
        'period_label',
        'notes',
        'payload',
        'status',
        'reported_by',
        'received_by',
        'received_at',
        'receipt_note',
    ];

    protected $casts = [
        'payload' => 'array',
        'received_at' => 'datetime',
    ];

    private static bool $tableVerified = false;

    /**
     * Auto-create kantor_reports on shared hosting when FTP deploy skips artisan migrate.
     */
    public static function ensureTableExists(): void
    {
        if (self::$tableVerified) {
            return;
        }

        if (!Schema::hasTable('kantor_reports')) {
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

        self::$tableVerified = true;
    }
}
