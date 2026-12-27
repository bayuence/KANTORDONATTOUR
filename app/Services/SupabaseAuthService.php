<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SupabaseAuthService
{
    /**
     * Authenticate directly against the existing Supabase public."User" table.
     * Returns ['status' => 'ok'|'forbidden'|'not_found'|'unavailable', ...].
     */
    public function attemptDirectLogin(string $name, string $dob): array
    {
        if (!config('kantordonattour.supabase.direct_login', true)) {
            return ['status' => 'unavailable'];
        }

        if (DB::getDriverName() !== 'pgsql') {
            return ['status' => 'unavailable'];
        }

        $table = config('kantordonattour.supabase.user_table', 'public."User"');

        try {
            $user = DB::selectOne(
                "SELECT id, name, role, photo FROM {$table} WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) AND CAST(dob AS date) = ? LIMIT 1",
                [$name, $dob]
            );

            if (!$user) {
                return ['status' => 'not_found'];
            }

            $role = strtolower((string) ($user->role ?? 'employee'));

            if ($role === 'deleted') {
                return ['status' => 'not_found'];
            }

            if ($role !== 'admin') {
                return [
                    'status' => 'forbidden',
                    'message' => 'Akses ditolak. Web Kantor hanya untuk akun Admin.',
                ];
            }

            return [
                'status' => 'ok',
                'user' => [
                    'external_id' => (string) $user->id,
                    'name' => (string) $user->name,
                    'dob' => $dob,
                    'role' => 'admin',
                    'division_name' => 'Head Office',
                    'photo_url' => $user->photo ?? null,
                ],
            ];
        } catch (\Throwable $e) {
            Log::warning('Direct Supabase User table query failed, falling back', [
                'error' => $e->getMessage(),
            ]);

            return ['status' => 'unavailable'];
        }
    }

    public function suggestAdminNames(string $query): array
    {
        if (!config('kantordonattour.supabase.direct_login', true) || DB::getDriverName() !== 'pgsql') {
            return [];
        }

        $table = config('kantordonattour.supabase.user_table', 'public."User"');

        try {
            $rows = DB::select(
                "SELECT u.name, COALESCE(d.name, 'Head Office') AS division_name
                 FROM {$table} u
                 LEFT JOIN public.\"Division\" d ON d.id = u.\"divisionId\"
                 WHERE LOWER(COALESCE(u.role::text, '')) = 'admin' AND LOWER(u.name) LIKE ?
                 ORDER BY u.name
                 LIMIT 6",
                ['%' . mb_strtolower($query) . '%']
            );

            return array_map(fn ($r) => [
                'name' => (string) $r->name,
                'division' => (string) ($r->division_name ?? 'Head Office'),
            ], $rows);
        } catch (\Throwable) {
            return [];
        }
    }
}
