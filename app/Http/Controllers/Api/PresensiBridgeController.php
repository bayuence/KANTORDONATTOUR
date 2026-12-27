<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PresensiBridgeController extends Controller
{
    private function authorizeBridge(Request $request): ?JsonResponse
    {
        $secret = (string) config('kantordonattour.presensi_bridge_secret', '');
        if ($secret === '') {
            return response()->json([
                'ok' => false,
                'error' => 'PRESENSI_BRIDGE_SECRET belum dikonfigurasi.',
            ], 503);
        }

        $token = (string) $request->bearerToken();
        if ($token === '' || !hash_equals($secret, $token)) {
            return response()->json([
                'ok' => false,
                'error' => 'Unauthorized',
            ], 401);
        }

        return null;
    }

    public function health(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeBridge($request)) {
            return $denied;
        }

        $connName = (string) config('kantordonattour.presensi_db_connection', 'mysql_presensi');
        $db = DB::connection($connName);
        $db->getPdo();

        return response()->json([
            'ok' => true,
            'connection' => $connName,
            'driver' => config("database.connections.{$connName}.driver"),
            'database' => $db->getDatabaseName(),
        ]);
    }

    public function query(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeBridge($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'sql' => ['required', 'string'],
            'params' => ['sometimes', 'array'],
            'mode' => ['sometimes', 'in:select,execute'],
        ]);

        $sql = trim($validated['sql']);
        $params = $validated['params'] ?? [];
        $mode = $validated['mode'] ?? (preg_match('/^(SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i', $sql) ? 'select' : 'execute');

        $connName = (string) config('kantordonattour.presensi_db_connection', 'mysql_presensi');
        $db = DB::connection($connName);

        if ($mode === 'select') {
            $rows = $db->select($sql, $params);

            return response()->json([
                'ok' => true,
                'rows' => array_map(fn ($r) => (array) $r, $rows),
            ]);
        }

        $affected = $db->affectingStatement($sql, $params);

        return response()->json([
            'ok' => true,
            'affectedRows' => $affected,
        ]);
    }
}
