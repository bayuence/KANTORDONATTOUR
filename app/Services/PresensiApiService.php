<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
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
        $this->timeout = config('kantordonattour.presensi.timeout', 5);
        $this->cacheTtl = config('kantordonattour.presensi.cache_ttl', 600);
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

    /**
     * Warm/fetch all 4 Presensi endpoints concurrently in a single HTTP pool.
     */
    public function getMonitoringBundle(?string $date = null, ?string $month = null, bool $fresh = false): array
    {
        $month = $month ?: now()->format('Y-m');
        $dailyKey = 'presensi.daily.' . ($date ?? 'today');
        $monthlyKey = "presensi.monthly.{$month}";
        $leavesKey = 'presensi.leave_requests';
        $kontenKey = "presensi.konten.{$month}";

        if ($fresh) {
            Cache::forget($dailyKey);
            Cache::forget($monthlyKey);
            Cache::forget($leavesKey);
            Cache::forget($kontenKey);
        }

        $missing = [];
        if (!Cache::has($dailyKey)) {
            $missing['daily'] = fn (Pool $pool) => $pool->as('daily')->connectTimeout(3)->timeout($this->timeout)->acceptJson()
                ->get("{$this->baseUrl}/api/reports/daily", $date ? ['date' => $date] : []);
        }
        if (!Cache::has($monthlyKey)) {
            $missing['monthly'] = fn (Pool $pool) => $pool->as('monthly')->connectTimeout(3)->timeout(15)->acceptJson()
                ->get("{$this->baseUrl}/api/reports/monthly-detail", ['month' => $month]);
        }
        if (!Cache::has($leavesKey)) {
            $missing['leaves'] = fn (Pool $pool) => $pool->as('leaves')->connectTimeout(3)->timeout(4)->acceptJson()
                ->get("{$this->baseUrl}/api/leave-requests");
        }
        if (!Cache::has($kontenKey)) {
            $missing['konten'] = fn (Pool $pool) => $pool->as('konten')->connectTimeout(3)->timeout($this->timeout)->acceptJson()
                ->get("{$this->baseUrl}/api/konten/rekap", ['bulan' => $month]);
        }

        $responses = !empty($missing) ? Http::pool(fn (Pool $pool) => array_map(fn ($fn) => $fn($pool), $missing)) : [];

        if (isset($responses['daily']) && !($responses['daily'] instanceof \Throwable) && $responses['daily']->successful()) {
            Cache::put($dailyKey, $this->normalizeDailyPayload($responses['daily']->json() ?? [], $date), $this->cacheTtl);
        }
        if (isset($responses['monthly']) && !($responses['monthly'] instanceof \Throwable) && $responses['monthly']->successful()) {
            $mData = $responses['monthly']->json() ?? [];
            $mUsers = collect($mData['users'] ?? [])->filter(fn ($u) => strtoupper((string) ($u['user']['role'] ?? '')) !== 'DELETED')->values()->all();
            Cache::put($monthlyKey, [
                'ok' => true, 'error' => null, 'month' => $mData['month'] ?? $month,
                'periodLabel' => $mData['periodLabel'] ?? $month, 'days' => $mData['days'] ?? [], 'users' => $mUsers,
            ], $this->cacheTtl * 2);
        }
        if (isset($responses['leaves']) && !($responses['leaves'] instanceof \Throwable) && $responses['leaves']->successful()) {
            $lData = $responses['leaves']->json() ?? [];
            $lItems = $lData['items'] ?? $lData['data'] ?? (is_array($lData) && array_is_list($lData) ? $lData : []);
            Cache::put($leavesKey, ['ok' => true, 'error' => null, 'items' => $lItems], $this->cacheTtl);
        }
        if (isset($responses['konten']) && !($responses['konten'] instanceof \Throwable) && $responses['konten']->successful()) {
            $kData = $responses['konten']->json() ?? [];
            Cache::put($kontenKey, ['ok' => true, 'error' => null, 'bulan' => $kData['bulan'] ?? $month, 'data' => $kData], $this->cacheTtl * 2);
        }

        return [
            'daily' => $this->getDailyReport($date, false),
            'monthly' => $this->getMonthlyDetail($month, false),
            'leaves' => $this->getLeaveRequests(false),
            'konten' => $this->getKontenRekap($month, false),
        ];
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

            return $this->normalizeDailyPayload($result['data'], $query['date'] ?? null);
        });
    }

    private function normalizeDailyPayload(array $data, ?string $fallbackDate = null): array
    {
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
            'date' => $data['date'] ?? $fallbackDate ?? now()->format('Y-m-d'),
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
    }

    public function getMonthlyDetail(?string $month = null, bool $fresh = false): array
    {
        $month = $month ?: now()->format('Y-m');
        $cacheKey = "presensi.monthly.{$month}";

        if ($fresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ($cached['ok'] ?? false)) {
            return $cached;
        }

        $result = $this->get('/api/reports/monthly-detail', ['month' => $month], 15);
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

        $payload = [
            'ok' => true,
            'error' => null,
            'month' => $data['month'] ?? $month,
            'periodLabel' => $data['periodLabel'] ?? $month,
            'days' => $data['days'] ?? [],
            'users' => $users,
        ];

        Cache::put($cacheKey, $payload, $this->cacheTtl * 2);

        return $payload;
    }

    public function getLeaveRequests(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget('presensi.leave_requests');
        }

        return Cache::remember('presensi.leave_requests', $this->cacheTtl, function () {
            $result = $this->get('/api/leave-requests', [], 4);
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

    public function getKontenRekap(?string $month = null, bool $fresh = false): array
    {
        $month = $month ?: now()->format('Y-m');
        $cacheKey = "presensi.konten.{$month}";

        if ($fresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, $this->cacheTtl * 2, function () use ($month) {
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

    public function summarizeMonthlyRange(array $users, string $startDate, string $endDate): array
    {
        return array_map(function (array $entry) use ($startDate, $endDate) {
            $daily = $entry['dailyData'] ?? [];
            if (empty($daily)) {
                return $entry;
            }

            $workDays = 0;
            $present = 0;
            $late = 0;
            $izin = 0;
            $sakit = 0;
            $absent = 0;
            $overtime = 0;

            foreach ($daily as $day => $info) {
                if ($day < $startDate || $day > $endDate || !empty($info['isBeforeJoin'])) {
                    continue;
                }
                if (!empty($info['isOff'])) {
                    continue;
                }

                $status = strtolower((string) ($info['status'] ?? ''));
                if ($status === 'upcoming') {
                    continue;
                }

                $workDays++;
                if (!empty($info['inTime']) || $status === 'present' || $status === 'late') {
                    $present++;
                    if (!empty($info['isLate']) || $status === 'late') {
                        $late++;
                    }
                } elseif ($status === 'izin') {
                    $izin++;
                } elseif ($status === 'sakit') {
                    $sakit++;
                } else {
                    $absent++;
                }

                if (!empty($info['isOvertime'])) {
                    $overtime++;
                }
            }

            $entry['summary'] = [
                'totalWorkDays' => $workDays,
                'totalPresent' => $present,
                'totalLateCount' => $late,
                'totalIzin' => $izin,
                'totalSakit' => $sakit,
                'totalAbsent' => $absent,
                'totalOvertimeDays' => $overtime,
                'presencePercent' => $workDays > 0 ? (int) round(($present / $workDays) * 100) : 0,
            ];

            return $entry;
        }, $users);
    }

    public function summarizeKontenRange(array $kontenUsers, string $startDate, string $endDate): array
    {
        return array_map(function (array $row) use ($startDate, $endDate) {
            $harian = $row['harian'] ?? [];
            if (empty($harian)) {
                return $row;
            }

            $totalKonten = 0;
            $totalFoto = 0;
            $totalVideo = 0;
            $totalFyp = 0;
            $totalViews = 0;
            $totalFeeKonten = 0;
            $totalFeeFyp = 0;
            $totalFee = 0;

            foreach ($harian as $day => $dayInfo) {
                if ($day < $startDate || $day > $endDate) {
                    continue;
                }

                $items = $dayInfo['items'] ?? [];
                if (!empty($items) && is_array($items)) {
                    foreach ($items as $item) {
                        if (!is_array($item)) {
                            continue;
                        }
                        $totalKonten++;
                        $jenis = strtoupper((string) ($item['jenis'] ?? ''));
                        if ($jenis === 'FOTO') {
                            $totalFoto++;
                        } else {
                            $totalVideo++;
                        }
                        if (!empty($item['isFyp'])) {
                            $totalFyp++;
                        }
                        $totalViews += (int) ($item['views'] ?? 0);
                        $fk = (int) ($item['feeKonten'] ?? 0);
                        $ff = (int) ($item['feeFyp'] ?? 0);
                        $totalFeeKonten += $fk;
                        $totalFeeFyp += $ff;
                        $totalFee += (int) ($item['totalFee'] ?? ($fk + $ff));
                    }
                } else {
                    $cnt = (int) ($dayInfo['konten'] ?? 0);
                    $totalKonten += $cnt;
                    if (strtoupper((string) ($dayInfo['jenis'] ?? '')) === 'FOTO') {
                        $totalFoto += $cnt;
                    } else {
                        $totalVideo += $cnt;
                    }
                    if (!empty($dayInfo['fyp'])) {
                        $totalFyp++;
                    }
                }
            }

            $row['totalKonten'] = $totalKonten;
            $row['totalFoto'] = $totalFoto;
            $row['totalVideo'] = $totalVideo;
            $row['totalFyp'] = $totalFyp;
            $row['totalViews'] = $totalViews;
            $row['totalFeeKonten'] = $totalFeeKonten;
            $row['totalFeeFyp'] = $totalFeeFyp;
            $row['totalFee'] = $totalFee;

            return $row;
        }, $kontenUsers);
    }

    private function get(string $path, array $query = [], ?int $customTimeout = null): array
    {
        try {
            $response = Http::connectTimeout(3)
                ->timeout($customTimeout ?? $this->timeout)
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
