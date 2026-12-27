<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PresensiApiService
{
    private string $baseUrl;
    private int $timeout;
    private int $cacheTtl;

    public function __construct()
    {
        $this->baseUrl = config('kantordonattour.presensi.base_url');
        $this->timeout = config('kantordonattour.presensi.timeout', 12);
        $this->cacheTtl = config('kantordonattour.presensi.cache_ttl', 120);
    }

    /**
     * Authenticate against Presensi API using name & dob (YYYY-MM-DD).
     * Strictly enforces role === 'admin'.
     */
    public function attemptLogin(string $name, string $dob): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->acceptJson()
                ->post("{$this->baseUrl}/api/login", [
                    'name' => trim($name),
                    'dob' => $dob,
                ]);

            if ($response->successful()) {
                $payload = $response->json();
                $user = $payload['user'] ?? $payload['data'] ?? $payload;

                if (!is_array($user) || empty($user['name'])) {
                    return [
                        'status' => 'invalid',
                        'message' => 'Respons login dari server Presensi tidak valid.',
                    ];
                }

                $role = strtolower((string) ($user['role'] ?? 'employee'));
                if ($role !== 'admin') {
                    return [
                        'status' => 'forbidden',
                        'message' => 'Akses ditolak. Web Kantor hanya untuk akun Admin.',
                    ];
                }

                return [
                    'status' => 'ok',
                    'user' => [
                        'external_id' => $user['id'] ?? null,
                        'name' => $user['name'],
                        'dob' => $dob,
                        'role' => 'admin',
                        'division_name' => $user['division']['name'] ?? ($user['division_name'] ?? 'Head Office'),
                        'photo_url' => $user['photo'] ?? null,
                    ],
                ];
            }

            if (in_array($response->status(), [401, 403, 404, 422], true)) {
                return [
                    'status' => 'invalid',
                    'message' => $response->json('message') ?? 'Nama lengkap atau tanggal lahir tidak cocok.',
                ];
            }

            return [
                'status' => 'unreachable',
                'message' => 'Server Presensi mengembalikan status ' . $response->status(),
            ];
        } catch (ConnectionException $e) {
            Log::warning('Presensi API login connection failed', ['error' => $e->getMessage()]);
            return [
                'status' => 'unreachable',
                'message' => 'Tidak dapat terhubung ke server Presensi.',
            ];
        } catch (\Throwable $e) {
            Log::error('Presensi API login unexpected error', ['error' => $e->getMessage()]);
            return [
                'status' => 'unreachable',
                'message' => 'Terjadi kesalahan saat menghubungi server Presensi.',
            ];
        }
    }

    public function getDailyReport(?string $date = null, bool $fresh = false): array
    {
        $query = $date ? ['date' => $date] : [];
        $cacheKey = 'presensi.daily.' . ($date ?? 'today');

        if ($fresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($query) {
            $result = $this->get('/api/reports/daily', $query);
            if (!$result['ok']) {
                return [
                    'ok' => false,
                    'error' => $result['error'],
                    'date' => $query['date'] ?? now()->format('Y-m-d'),
                    'summary' => [
                        'totalUsers' => 0,
                        'totalPresent' => 0,
                        'totalLate' => 0,
                        'totalOnTime' => 0,
                        'totalOff' => 0,
                        'totalAbsent' => 0,
                        'totalLateSeconds' => 0,
                        'totalOvertime' => 0,
                    ],
                    'items' => [],
                    'divisions' => [],
                    'metrics' => [
                        'attendance_rate' => 0,
                        'punctuality_rate' => 0,
                        'discipline_score' => 0,
                    ],
                ];
            }

            $data = $result['data'];
            $summary = $data['summary'] ?? [];
            $items = collect($data['items'] ?? [])
                ->filter(fn ($item) => strtoupper((string) ($item['user']['role'] ?? '')) !== 'DELETED')
                ->values();

            $activeTotal = max(1, $items->count());
            $presentCount = (int) ($summary['totalPresent'] ?? $items->filter(fn ($i) => !empty($i['inRecord']))->count());
            $onTimeCount = (int) ($summary['totalOnTime'] ?? 0);
            $lateCount = (int) ($summary['totalLate'] ?? 0);

            $attendanceRate = round(($presentCount / $activeTotal) * 100, 1);
            $punctualityRate = $presentCount > 0 ? round(($onTimeCount / $presentCount) * 100, 1) : 0;
            $disciplineScore = round(($attendanceRate * 0.5) + ($punctualityRate * 0.5), 1);

            $divisions = $items->groupBy(fn ($i) => $i['user']['division']['name'] ?? 'Tanpa Divisi')
                ->map(function ($group, $divisionName) {
                    $total = $group->count();
                    $present = $group->filter(fn ($i) => !empty($i['inRecord']))->count();
                    $late = $group->filter(fn ($i) => !empty($i['isLate']))->count();
                    $overtime = $group->filter(fn ($i) => !empty($i['isOvertime']))->count();

                    return [
                        'name' => $divisionName,
                        'total' => $total,
                        'present' => $present,
                        'late' => $late,
                        'absent' => max(0, $total - $present),
                        'overtime' => $overtime,
                        'attendance_rate' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
                    ];
                })
                ->sortByDesc('attendance_rate')
                ->values()
                ->all();

            return [
                'ok' => true,
                'error' => null,
                'date' => $data['date'] ?? now()->format('Y-m-d'),
                'summary' => $summary,
                'items' => $items->all(),
                'divisions' => $divisions,
                'metrics' => [
                    'active_employees' => $items->count(),
                    'attendance_rate' => $attendanceRate,
                    'punctuality_rate' => $punctualityRate,
                    'discipline_score' => $disciplineScore,
                    'late_count' => $lateCount,
                ],
            ];
        });
    }

    public function getMonthlyDetail(?string $month = null): array
    {
        $month = $month ?: now()->format('Y-m');
        $cacheKey = "presensi.monthly.{$month}";

        return Cache::remember($cacheKey, $this->cacheTtl * 2, function () use ($month) {
            $result = $this->get('/api/reports/monthly-detail', ['month' => $month]);
            if (!$result['ok']) {
                return [
                    'ok' => false,
                    'error' => $result['error'],
                    'month' => $month,
                    'periodLabel' => $month,
                    'users' => [],
                ];
            }

            $data = $result['data'];
            $users = collect($data['users'] ?? [])
                ->filter(fn ($u) => strtoupper((string) ($u['user']['role'] ?? '')) !== 'DELETED')
                ->values()
                ->all();

            return [
                'ok' => true,
                'error' => null,
                'month' => $data['month'] ?? $month,
                'periodLabel' => $data['periodLabel'] ?? $month,
                'days' => $data['days'] ?? [],
                'users' => $users,
            ];
        });
    }

    public function getLeaveRequests(): array
    {
        return Cache::remember('presensi.leave_requests', $this->cacheTtl, function () {
            $result = $this->get('/api/leave-requests', [], 8);
            if (!$result['ok']) {
                return [
                    'ok' => false,
                    'error' => $result['error'],
                    'items' => [],
                ];
            }

            $data = $result['data'];
            $items = $data['items'] ?? $data['data'] ?? (is_array($data) && array_is_list($data) ? $data : []);

            return [
                'ok' => true,
                'error' => null,
                'items' => $items,
            ];
        });
    }

    public function getKontenRekap(?string $month = null): array
    {
        $month = $month ?: now()->format('Y-m');
        return Cache::remember("presensi.konten.{$month}", $this->cacheTtl * 2, function () use ($month) {
            $result = $this->get('/api/konten/rekap', ['bulan' => $month]);
            if (!$result['ok']) {
                return [
                    'ok' => false,
                    'error' => $result['error'],
                    'bulan' => $month,
                    'data' => [],
                ];
            }

            return [
                'ok' => true,
                'error' => null,
                'bulan' => $result['data']['bulan'] ?? $month,
                'data' => $result['data'],
            ];
        });
    }

    private function get(string $path, array $query = [], ?int $customTimeout = null): array
    {
        try {
            $response = Http::timeout($customTimeout ?? $this->timeout)
                ->acceptJson()
                ->get("{$this->baseUrl}{$path}", $query);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'data' => $response->json() ?? [],
                    'error' => null,
                ];
            }

            return [
                'ok' => false,
                'data' => [],
                'error' => 'API Presensi mengembalikan HTTP ' . $response->status(),
            ];
        } catch (ConnectionException $e) {
            Log::warning("Presensi API timeout/connection error on {$path}", ['error' => $e->getMessage()]);
            return [
                'ok' => false,
                'data' => [],
                'error' => 'Koneksi ke API Presensi timeout atau tidak terjangkau.',
            ];
        } catch (\Throwable $e) {
            Log::error("Presensi API error on {$path}", ['error' => $e->getMessage()]);
            return [
                'ok' => false,
                'data' => [],
                'error' => 'Gagal memproses data dari API Presensi.',
            ];
        }
    }
}
