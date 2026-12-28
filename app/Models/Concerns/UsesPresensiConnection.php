<?php

namespace App\Models\Concerns;

trait UsesPresensiConnection
{
    public function getConnectionName(): string
    {
        return (string) config('kantordonattour.presensi_db_connection', 'pgsql');
    }

    public function getTable(): string
    {
        $conn = $this->getConnectionName();
        $driver = config("database.connections.{$conn}.driver");
        $base = $this->table ?? parent::getTable();

        if (in_array($driver, ['mysql', 'mariadb', 'presensi_bridge'], true)) {
            return strtolower($base);
        }

        return $base;
    }
}
