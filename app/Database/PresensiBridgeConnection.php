<?php

namespace App\Database;

use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PresensiBridgeConnection extends MySqlConnection
{
    public function select($query, $bindings = [], $useReadPdo = true)
    {
        return $this->run($query, $bindings, function ($query, $bindings) {
            if ($this->pretending()) {
                return [];
            }

            $data = $this->postBridge($query, $bindings, 'select');

            return array_map(static fn ($row) => (object) $row, $data['rows'] ?? []);
        });
    }

    public function insert($query, $bindings = [], $sequence = null)
    {
        return $this->statement($query, $bindings);
    }

    public function statement($query, $bindings = [])
    {
        return $this->affectingStatement($query, $bindings) >= 0;
    }

    public function affectingStatement($query, $bindings = [])
    {
        return $this->run($query, $bindings, function ($query, $bindings) {
            if ($this->pretending()) {
                return 0;
            }

            $data = $this->postBridge($query, $bindings, 'execute');

            return (int) ($data['affectedRows'] ?? 0);
        });
    }

    public function unprepared($query)
    {
        return $this->statement($query, []);
    }

    private function postBridge(string $sql, array $bindings, string $mode): array
    {
        $url = rtrim((string) $this->getConfig('url'), '/');
        $secret = (string) $this->getConfig('secret');

        if ($url === '' || $secret === '') {
            throw new RuntimeException('PRESENSI_BRIDGE_URL atau PRESENSI_BRIDGE_SECRET belum dikonfigurasi.');
        }

        $params = array_map(function ($value) {
            if ($value instanceof \DateTimeInterface) {
                return $value->format('Y-m-d H:i:s');
            }
            if (is_bool($value)) {
                return $value ? 1 : 0;
            }
            return $value;
        }, array_values($this->prepareBindings($bindings)));

        $response = Http::withToken($secret)
            ->acceptJson()
            ->timeout(20)
            ->post("{$url}/query", [
                'sql_b64' => base64_encode($sql),
                'params' => $params,
                'mode' => $mode,
            ]);

        if (!$response->successful() || !($response->json('ok'))) {
            $msg = $response->json('error') ?? $response->body();
            throw new RuntimeException("PresensiBridge HTTP {$response->status()}: {$msg}");
        }

        return $response->json();
    }
}
