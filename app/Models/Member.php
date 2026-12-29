<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Member extends Model
{
    protected $table = 'members';

    protected $fillable = [
        'name',
        'phone',
    ];

    private static bool $tableVerified = false;

    /**
     * Auto-create members table on shared hosting when FTP deploy skips artisan migrate.
     */
    public static function ensureTableExists(): void
    {
        if (self::$tableVerified) {
            return;
        }

        if (!Schema::hasTable('members')) {
            Schema::create('members', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('phone', 30)->unique();
                $table->timestamps();
            });
        }

        self::$tableVerified = true;
    }
}
