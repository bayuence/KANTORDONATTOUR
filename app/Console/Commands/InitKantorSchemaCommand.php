<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class InitKantorSchemaCommand extends Command
{
    protected $signature = 'kantor:init-schema';

    protected $description = 'Create the dedicated PostgreSQL schema (kantor) on Supabase if it does not exist';

    public function handle(): int
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->info('Database driver is not pgsql. Skipping PostgreSQL schema creation.');
            return self::SUCCESS;
        }

        $schema = preg_replace('/[^a-zA-Z0-9_]/', '', (string) env('DB_SCHEMA', 'kantor')) ?: 'kantor';

        // Temporarily reset search_path to public so we can create the target schema cleanly
        $pdo = DB::connection()->getPdo();
        $pdo->exec("CREATE SCHEMA IF NOT EXISTS \"{$schema}\"");

        $this->info("Schema PostgreSQL \"{$schema}\" siap digunakan.");

        return self::SUCCESS;
    }
}
