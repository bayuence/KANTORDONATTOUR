<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('office_folders', 'sort_order')) {
            Schema::table('office_folders', function (Blueprint $table) {
                $table->integer('sort_order')->default(0)->after('division');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('office_folders', 'sort_order')) {
            Schema::table('office_folders', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }
    }
};
