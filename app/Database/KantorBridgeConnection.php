<?php

namespace App\Database;

use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class KantorBridgeConnection extends MySqlConnection
{
    private string $bridgeLastInsertId = '0';
    private ?object $bridgePdo = null;

    public function getPdo()
    {
        if ($this->bridgePdo === null) {
            $conn = $this;
            $this->bridgePdo = new class($conn) {
                public function __construct(private KantorBridgeConnection $conn) {}

                public function lastInsertId(?string $name = null): string|false
                {
                    return $this->conn->getBridgeLastInsertId();
                }

                public function beginTransaction(): bool
                {
                    return true;
                }

                public function commit(): bool
                {
                    return true;
                }

                public function rollBack(): bool
                {
                    return true;
                }

                public function inTransaction(): bool
                {
                    return false;
                }
            };
        }

        return $this->bridgePdo;
    }

    public function getBridgeLastInsertId(): string
    {
        return $this->bridgeLastInsertId;
    }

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
            if (isset($data['lastInsertId']) && (string) $data['lastInsertId'] !== '0') {
                $this->bridgeLastInsertId = (string) $data['lastInsertId'];
            }

            return (int) ($data['affectedRows'] ?? 0);
        });
    }

    public function unprepared($query)
    {
        return $this->statement($query, []);
    }

    private function postBridge(string $sql, array $bindings, string $mode): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $url = rtrim((string) ($this->getConfig('endpoint') ?: $this->getConfig('url') ?: config('database.connections.kantor_bridge.endpoint')), '/');
        $secret = (string) ($this->getConfig('secret') ?: config('database.connections.kantor_bridge.secret') ?: config('kantordonattour.presensi_bridge_secret'));

        if ($url === '' || $secret === '') {
            throw new RuntimeException('KANTOR_BRIDGE_URL atau KANTOR_BRIDGE_SECRET belum dikonfigurasi.');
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

        $encoded = base64_encode((string) json_encode([
            'sql_b64' => base64_encode($sql),
            'params' => $params,
            'mode' => $mode,
        ]));

        $client = Http::withToken($secret)->acceptJson()->timeout(20);

        if ($mode === 'select' && strlen($encoded) < 3500) {
            $response = $client->get("{$url}/query", ['payload' => $encoded]);
        } else {
            $response = $client->post("{$url}/query", ['payload' => $encoded]);
        }

        if (!$response->successful() || !($response->json('ok'))) {
            $msg = $response->json('error') ?? $response->body();
            throw new RuntimeException("KantorBridge HTTP {$response->status()}: {$msg}");
        }

        return $response->json();
    }
}
