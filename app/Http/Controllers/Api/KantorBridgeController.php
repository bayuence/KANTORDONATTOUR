<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KantorBridgeController extends Controller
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

        $token = (string) ($request->bearerToken() ?: $request->header('X-Bridge-Token', ''));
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

        $db = DB::connection();
        $db->getPdo();

        return response()->json([
            'ok' => true,
            'connection' => $db->getName(),
            'driver' => $db->getDriverName(),
            'database' => $db->getDatabaseName(),
        ]);
    }

    public function query(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeBridge($request)) {
            return $denied;
        }

        if ($request->filled('payload')) {
            $decoded = json_decode((string) base64_decode((string) $request->input('payload'), true), true);
            if (!is_array($decoded)) {
                return response()->json(['ok' => false, 'error' => 'Invalid payload.'], 422);
            }
            $request->merge($decoded);
        }

        $validated = $request->validate([
            'sql' => ['required_without:sql_b64', 'string'],
            'sql_b64' => ['required_without:sql', 'string'],
            'params' => ['sometimes', 'array'],
            'mode' => ['sometimes', 'in:select,execute'],
        ]);

        $rawSql = $validated['sql'] ?? base64_decode((string) ($validated['sql_b64'] ?? ''), true);
        if (!is_string($rawSql) || trim($rawSql) === '') {
            return response()->json([
                'ok' => false,
                'error' => 'Invalid SQL payload.',
            ], 422);
        }

        $sql = trim($rawSql);
        $params = $validated['params'] ?? [];
        $mode = $validated['mode'] ?? (preg_match('/^(SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i', $sql) ? 'select' : 'execute');

        $db = DB::connection();

        if ($mode === 'select') {
            $rows = $db->select($sql, $params);

            return response()->json([
                'ok' => true,
                'rows' => array_map(fn ($r) => (array) $r, $rows),
            ]);
        }

        $affected = $db->affectingStatement($sql, $params);
        $lastInsertId = '0';
        try {
            $lastInsertId = (string) ($db->getPdo()->lastInsertId() ?: '0');
        } catch (\Throwable) {
            $lastInsertId = '0';
        }

        return response()->json([
            'ok' => true,
            'affectedRows' => $affected,
            'lastInsertId' => $lastInsertId,
        ]);
    }
}
