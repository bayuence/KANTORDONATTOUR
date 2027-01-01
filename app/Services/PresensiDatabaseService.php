<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\FeeSettings;
use App\Models\KontenRecord;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\PresensiUser;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PresensiDatabaseService
{
    private const TZ = 'Asia/Jakarta';

    private function rememberPresensi(string $key, bool $fresh, callable $callback): array
    {
        if ($fresh || app()->runningUnitTests()) {
            return $callback();
        }

        $connName = (string) config('kantordonattour.presensi_db_connection', 'pgsql');
        $isRemote = in_array($connName, ['pgsql', 'presensi_bridge'], true);
        $ttl = $isRemote ? 60 : 10;

        $cached = Cache::get($key);
        if (is_array($cached) && !empty($cached['ok'])) {
            return $cached;
        }

        if ($connName === 'presensi_bridge' && function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $result = $callback();
        if (!empty($result['ok'])) {
            Cache::put($key, $result, $ttl);
        }

        return $result;
    }

    /**
     * Authenticate directly against Supabase "User" table via Eloquent ORM.
     */
    public function attemptLogin(string $name, string $dob): array
    {
        try {
            $users = PresensiUser::with('division')
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($name))])
                ->whereRaw("UPPER(COALESCE(role, '')) != ?", ['DELETED'])
                ->get();

            $matched = $users->first(function (PresensiUser $u) use ($dob) {
                if (empty($u->dob)) {
                    return false;
                }
                try {
                    return Carbon::parse($u->dob)->format('Y-m-d') === $dob;
                } catch (\Throwable) {
                    return (string) $u->dob === $dob;
                }
            });

            if (!$matched) {
                return [
                    'status' => 'invalid',
                    'message' => 'Nama lengkap atau tanggal lahir tidak cocok.',
                ];
            }

            if (strtolower((string) $matched->role) !== 'admin') {
                return [
                    'status' => 'forbidden',
                    'message' => 'Akses ditolak. Web Kantor hanya untuk akun Admin.',
                ];
            }

            return [
                'status' => 'ok',
                'user' => [
                    'external_id' => $matched->id,
                    'name' => $matched->name,
                    'dob' => $dob,
                    'role' => 'admin',
                    'division_name' => $matched->division?->name ?? 'IT',
                    'photo_url' => $matched->photo,
                ],
            ];
        } catch (\Throwable $e) {
            Log::warning('PresensiDatabaseService login failed', ['error' => $e->getMessage()]);

            return [
                'status' => 'unreachable',
                'message' => 'Tidak dapat terhubung ke database Presensi.',
            ];
        }
    }

    public function suggestAdminNames(string $query): array
    {
        $q = mb_strtolower(trim($query));
        if ($q === '') {
            return [];
        }

        try {
            return PresensiUser::with('division')
                ->whereRaw("LOWER(COALESCE(role, '')) = ?", ['admin'])
                ->whereRaw('LOWER(name) LIKE ?', ["%{$q}%"])
                ->orderBy('name')
                ->limit(6)
                ->get(['id', 'name', 'divisionId'])
                ->map(fn (PresensiUser $u) => [
                    'name' => $u->name,
                    'division' => $u->division?->name ?? 'IT',
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    public function getMonitoringBundle(?string $date = null, ?string $month = null, bool $fresh = false): array
    {
        $daily = $this->getDailyReport($date, $fresh);
        $monthly = $this->getMonthlyDetail($month, $fresh);
        $leaves = $this->getLeaveRequests($fresh);
        $konten = $this->getKontenRekap($month, $fresh);

        return compact('daily', 'monthly', 'leaves', 'konten');
    }

    public function getDailyReport(?string $date = null, bool $fresh = false): array
    {
        $targetDate = $date ?: Carbon::now(self::TZ)->format('Y-m-d');

        return $this->rememberPresensi("presensi_db:daily:{$targetDate}", $fresh, function () use ($targetDate) {
            return $this->buildDailyReport($targetDate);
        });
    }

    private function buildDailyReport(string $targetDate): array
    {
        try {
            $users = PresensiUser::with('division')
                ->whereRaw("UPPER(COALESCE(role, '')) != ?", ['DELETED'])
                ->orderBy('name')
                ->get(['id', 'name', 'dob', 'phone', 'role', 'divisionId']);

            $utcStart = Carbon::createFromFormat('Y-m-d', $targetDate, self::TZ)->startOfDay()->utc();
            $utcEnd = Carbon::createFromFormat('Y-m-d', $targetDate, self::TZ)->endOfDay()->utc();

            // Never select "photo" column on list/report queries
            $attendances = Attendance::select(['id', 'userId', 'type', 'location', 'timestamp'])
                ->whereBetween('timestamp', [$utcStart->format('Y-m-d H:i:s'), $utcEnd->format('Y-m-d H:i:s')])
                ->orderBy('timestamp')
                ->get()
                ->groupBy('userId');

            $schedules = Schedule::with('shift')
                ->where('date', $targetDate)
                ->get()
                ->keyBy('userId');

            $approvedOvertimes = Overtime::where('date', $targetDate)
                ->whereRaw("LOWER(COALESCE(status, '')) = ?", ['approved'])
                ->get()
                ->keyBy('userId');

            $totalPresent = 0;
            $totalLate = 0;
            $totalOnTime = 0;
            $totalOvertime = 0;
            $items = [];

            foreach ($users as $user) {
                $userAtt = $attendances->get($user->id, collect());
                $inAtt = $userAtt->firstWhere('type', 'in');
                $outAtt = $userAtt->where('type', 'out')->last();
                $schedule = $schedules->get($user->id);
                $shift = $schedule?->shift;
                $overtime = $approvedOvertimes->get($user->id);

                $isLate = false;
                $lateSeconds = 0;

                if ($inAtt) {
                    $totalPresent++;
                    if ($shift && !empty($shift->checkInTime)) {
                        $inWib = Carbon::parse($inAtt->timestamp)->setTimezone(self::TZ);
                        $shiftInWib = Carbon::createFromFormat('Y-m-d H:i', "{$targetDate} {$shift->checkInTime}", self::TZ);
                        if ($inWib->gt($shiftInWib)) {
                            $isLate = true;
                            $lateSeconds = (int) $shiftInWib->diffInSeconds($inWib);
                            $totalLate++;
                        } else {
                            $totalOnTime++;
                        }
                    } else {
                        $totalOnTime++;
                    }
                }

                $isOvertime = $overtime !== null;
                if ($isOvertime) {
                    $totalOvertime++;
                }

                $items[] = [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'dob' => $user->dob,
                        'phone' => $user->phone,
                        'role' => $user->role,
                        'photo' => null,
                        'division' => [
                            'id' => $user->division?->id,
                            'name' => $user->division?->name ?? 'Tanpa Divisi',
                        ],
                    ],
                    'shift' => $shift ? [
                        'name' => $shift->name,
                        'checkInTime' => $shift->checkInTime,
                        'checkOutTime' => $shift->checkOutTime,
                    ] : null,
                    'inRecord' => $inAtt ? [
                        'id' => $inAtt->id,
                        'timestamp' => $inAtt->timestamp?->toIso8601String(),
                    ] : null,
                    'outRecord' => $outAtt ? [
                        'id' => $outAtt->id,
                        'timestamp' => $outAtt->timestamp?->toIso8601String(),
                    ] : null,
                    'isLate' => $isLate,
                    'lateSeconds' => $lateSeconds,
                    'isOvertime' => $isOvertime,
                    'overtimeStatus' => $overtime?->status,
                    'overtimeNote' => $overtime?->note,
                ];
            }

            $activeTotal = max(1, count($items));
            $totalAbsent = max(0, count($items) - $totalPresent);
            $attendanceRate = round(($totalPresent / $activeTotal) * 100, 1);
            $punctualityRate = $totalPresent > 0 ? round(($totalOnTime / $totalPresent) * 100, 1) : 0;
            $disciplineScore = round(($attendanceRate * 0.5) + ($punctualityRate * 0.5), 1);

            $divisions = collect($items)
                ->groupBy(fn ($i) => $i['user']['division']['name'])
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
                'date' => $targetDate,
                'summary' => [
                    'totalUsers' => count($items),
                    'totalPresent' => $totalPresent,
                    'totalLate' => $totalLate,
                    'totalOnTime' => $totalOnTime,
                    'totalOff' => 0,
                    'totalAbsent' => $totalAbsent,
                    'totalOvertime' => $totalOvertime,
                ],
                'items' => $items,
                'divisions' => $divisions,
                'metrics' => [
                    'active_employees' => count($items),
                    'attendance_rate' => $attendanceRate,
                    'punctuality_rate' => $punctualityRate,
                    'discipline_score' => $disciplineScore,
                    'late_count' => $totalLate,
                ],
            ];
        } catch (\Throwable $e) {
            Log::warning('PresensiDatabaseService::getDailyReport failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'error' => 'Database Presensi belum terhubung atau tabel belum tersedia.',
                'date' => $targetDate,
                'summary' => [
                    'totalUsers' => 0, 'totalPresent' => 0, 'totalLate' => 0,
                    'totalOnTime' => 0, 'totalOff' => 0, 'totalAbsent' => 0, 'totalOvertime' => 0,
                ],
                'items' => [],
                'divisions' => [],
                'metrics' => [
                    'active_employees' => 0, 'attendance_rate' => 0, 'punctuality_rate' => 0, 'discipline_score' => 0,
                ],
            ];
        }
    }

    public function getMonthlyDetail(?string $month = null, bool $fresh = false): array
    {
        $month = $month ?: Carbon::now(self::TZ)->format('Y-m');

        return $this->rememberPresensi("presensi_db:monthly:{$month}", $fresh, function () use ($month) {
            return $this->buildMonthlyDetail($month);
        });
    }

    private function formatDurationId(int $totalSeconds, bool $signed = false, string $secUnit = 'd'): string
    {
        $sign = '';
        if ($signed) {
            $sign = $totalSeconds < 0 ? '-' : '+';
        }
        $abs = abs($totalSeconds);
        $h = intdiv($abs, 3600);
        $m = intdiv($abs % 3600, 60);
        $s = $abs % 60;

        $parts = [];
        if ($h > 0) {
            $parts[] = "{$h}j";
        }
        if ($m > 0 || $h > 0) {
            $parts[] = "{$m}m";
        }
        $parts[] = "{$s}{$secUnit}";

        return $sign . implode(' ', $parts);
    }

    private function buildMonthlyDetail(string $month): array
    {
        $start = Carbon::createFromFormat('Y-m', $month, self::TZ)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $startStr = $start->format('Y-m-d');
        $endStr = $end->format('Y-m-d');

        $days = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $days[] = $d->format('Y-m-d');
        }

        try {
            $users = PresensiUser::with('division')
                ->whereRaw("UPPER(COALESCE(role, '')) != ?", ['DELETED'])
                ->orderBy('name')
                ->get(['id', 'name', 'role', 'divisionId', 'createdAt']);

            // Never select "photo" column
            $attendances = Attendance::select(['id', 'userId', 'type', 'timestamp'])
                ->whereBetween('timestamp', [
                    $start->copy()->utc()->format('Y-m-d H:i:s'),
                    $end->copy()->utc()->format('Y-m-d H:i:s'),
                ])
                ->orderBy('timestamp')
                ->get();

            $attByUserDate = [];
            foreach ($attendances as $att) {
                $wibDate = Carbon::parse($att->timestamp)->setTimezone(self::TZ)->format('Y-m-d');
                $attByUserDate[$att->userId][$wibDate][$att->type][] = $att;
            }

            $schedules = Schedule::with('shift')
                ->whereBetween('date', [$startStr, $endStr])
                ->get()
                ->groupBy('userId');

            $overtimes = Overtime::whereBetween('date', [$startStr, $endStr])
                ->whereRaw("LOWER(COALESCE(status, '')) = ?", ['approved'])
                ->get()
                ->groupBy('userId');

            // Never select "photo" column
            $leaves = LeaveRequest::select(['id', 'userId', 'requestDate', 'status', 'type'])
                ->whereBetween('requestDate', [$startStr, $endStr])
                ->whereRaw("LOWER(COALESCE(status, '')) = ?", ['approved'])
                ->get()
                ->groupBy('userId');

            $todayWib = Carbon::now(self::TZ)->format('Y-m-d');
            $resultUsers = [];

            foreach ($users as $user) {
                $userSchedules = $schedules->get($user->id, collect())->keyBy('date');
                $userOvertimes = $overtimes->get($user->id, collect())->keyBy('date');
                $userLeaves = $leaves->get($user->id, collect())->keyBy('requestDate');

                $dailyData = [];
                $workDays = 0;
                $present = 0;
                $late = 0;
                $izin = 0;
                $sakit = 0;
                $absent = 0;
                $offDays = 0;
                $overtimeDays = 0;

                foreach ($days as $day) {
                    if ($day > $todayWib) {
                        $dailyData[$day] = ['status' => 'upcoming', 'isOff' => false, 'isLate' => false, 'isOvertime' => false];
                        continue;
                    }

                    $sched = $userSchedules->get($day);
                    $shift = $sched?->shift;
                    $inList = $attByUserDate[$user->id][$day]['in'] ?? [];
                    $outList = $attByUserDate[$user->id][$day]['out'] ?? [];
                    $inAtt = $inList[0] ?? null;
                    $outAtt = !empty($outList) ? end($outList) : null;
                    $leave = $userLeaves->get($day);
                    $overtime = $userOvertimes->get($day);
                    $hasOvertime = $overtime !== null;

                    $shiftNameUpper = strtoupper(trim((string) ($shift?->name ?? '')));
                    $isOffDay = ($sched === null) || $shiftNameUpper === 'OFF' || str_contains($shiftNameUpper, 'LIBUR');

                    if (!$inAtt && !$leave && $isOffDay) {
                        $offDays++;
                        $dailyData[$day] = [
                            'shiftName' => $shift?->name,
                            'inTime' => null,
                            'outTime' => null,
                            'isOff' => true,
                            'isLate' => false,
                            'isOvertime' => false,
                            'status' => 'off',
                        ];
                        continue;
                    }

                    $workDays++;
                    $isLate = false;
                    $status = 'absent';
                    $inTimeStr = $inAtt ? Carbon::parse($inAtt->timestamp)->setTimezone(self::TZ)->format('H:i:s') : null;
                    $outTimeStr = $outAtt ? Carbon::parse($outAtt->timestamp)->setTimezone(self::TZ)->format('H:i:s') : null;
                    $inDelta = null;
                    $outDelta = null;
                    $workDuration = null;
                    $overtimeLabel = ($overtime && (int) $overtime->durationMinutes > 0)
                        ? $this->formatDurationId(((int) $overtime->durationMinutes) * 60, false, 'd')
                        : '-';

                    if ($inAtt) {
                        $present++;
                        $status = 'present';
                        $inWib = Carbon::parse($inAtt->timestamp)->setTimezone(self::TZ);
                        if ($shift && !empty($shift->checkInTime)) {
                            $shiftInWib = Carbon::createFromFormat('Y-m-d H:i', "{$day} {$shift->checkInTime}", self::TZ);
                            $diffIn = (int) $shiftInWib->diffInSeconds($inWib, false);
                            $inDelta = $this->formatDurationId($diffIn, true, 's');
                            if ($diffIn > 0) {
                                $isLate = true;
                                $late++;
                                $status = 'late';
                            }
                        }

                        if ($outAtt) {
                            $outWib = Carbon::parse($outAtt->timestamp)->setTimezone(self::TZ);
                            $workSec = max(0, (int) $inWib->diffInSeconds($outWib, false));
                            $workDuration = $this->formatDurationId($workSec, false, 'd');

                            if ($shift && !empty($shift->checkOutTime)) {
                                $shiftOutWib = Carbon::createFromFormat('Y-m-d H:i', "{$day} {$shift->checkOutTime}", self::TZ);
                                if ($shiftOutWib->lte($shiftInWib ?? $shiftOutWib)) {
                                    $shiftOutWib->addDay();
                                }
                                $diffOut = (int) $shiftOutWib->diffInSeconds($outWib, false);
                                $outDelta = $diffOut >= 0 ? 'Normal' : $this->formatDurationId($diffOut, true, 's');
                            }
                        } elseif ($shift && !empty($shift->checkOutTime)) {
                            $outDelta = null;
                        }
                    } elseif ($leave) {
                        $leaveType = strtolower((string) $leave->type);
                        if ($leaveType === 'sakit') {
                            $sakit++;
                            $status = 'sakit';
                        } else {
                            $izin++;
                            $status = 'izin';
                        }
                    } elseif (str_contains($shiftNameUpper, 'SAKIT')) {
                        $sakit++;
                        $status = 'sakit';
                    } elseif (str_contains($shiftNameUpper, 'IZIN') || str_contains($shiftNameUpper, 'CUTI')) {
                        $izin++;
                        $status = 'izin';
                    } else {
                        $absent++;
                    }

                    if ($hasOvertime) {
                        $overtimeDays++;
                    }

                    $dailyData[$day] = [
                        'shiftName' => $shift?->name,
                        'inTime' => $inTimeStr,
                        'outTime' => $outTimeStr,
                        'inDelta' => $inDelta,
                        'outDelta' => $outDelta,
                        'overtimeLabel' => $overtimeLabel,
                        'workDuration' => $workDuration,
                        'isOff' => false,
                        'isLate' => $isLate,
                        'isOvertime' => $hasOvertime,
                        'status' => $status,
                    ];
                }

                $resultUsers[] = [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'role' => $user->role,
                        'division' => [
                            'id' => $user->division?->id,
                            'name' => $user->division?->name ?? 'Tanpa Divisi',
                        ],
                    ],
                    'summary' => [
                        'totalWorkDays' => $workDays,
                        'totalPresent' => $present,
                        'totalLateCount' => $late,
                        'totalIzin' => $izin,
                        'totalSakit' => $sakit,
                        'totalAbsent' => $absent,
                        'totalOffDays' => $offDays,
                        'totalOvertimeDays' => $overtimeDays,
                        'presencePercent' => $workDays > 0 ? (int) round(($present / $workDays) * 100) : 0,
                    ],
                    'dailyData' => $dailyData,
                ];
            }

            return [
                'ok' => true,
                'error' => null,
                'month' => $month,
                'periodLabel' => "{$startStr} s/d {$endStr}",
                'days' => $days,
                'users' => $resultUsers,
            ];
        } catch (\Throwable $e) {
            Log::warning('PresensiDatabaseService::getMonthlyDetail failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'error' => 'Gagal memuat rekap bulanan dari database Presensi.',
                'month' => $month,
                'periodLabel' => "{$startStr} s/d {$endStr}",
                'days' => $days,
                'users' => [],
            ];
        }
    }

    public function getLeaveRequests(bool $fresh = false): array
    {
        return $this->rememberPresensi('presensi_db:leaves', $fresh, function () {
            return $this->buildLeaveRequests();
        });
    }

    private function buildLeaveRequests(): array
    {
        try {
            // Never select "photo" column on list queries
            $items = LeaveRequest::with('user.division')
                ->select(['id', 'userId', 'requestDate', 'reason', 'status', 'type', 'approvedBy', 'createdAt'])
                ->orderByDesc('requestDate')
                ->limit(100)
                ->get()
                ->map(fn (LeaveRequest $lv) => [
                    'id' => $lv->id,
                    'requestDate' => $lv->requestDate,
                    'type' => $lv->type,
                    'reason' => $lv->reason,
                    'status' => $lv->status,
                    'approvedBy' => $lv->approvedBy,
                    'payrollImpact' => strtolower((string) $lv->type) === 'izin' ? 'Potong Gaji' : 'Tidak Potong Gaji',
                    'user' => [
                        'id' => $lv->user?->id,
                        'name' => $lv->user?->name ?? '-',
                        'division' => $lv->user?->division?->name ?? '-',
                    ],
                ])
                ->all();

            return [
                'ok' => true,
                'error' => null,
                'items' => $items,
            ];
        } catch (\Throwable $e) {
            Log::warning('PresensiDatabaseService::getLeaveRequests failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'error' => 'Gagal memuat data izin/sakit dari database Presensi.',
                'items' => [],
            ];
        }
    }

    public function getKontenRekap(?string $month = null, bool $fresh = false): array
    {
        $month = $month ?: Carbon::now(self::TZ)->format('Y-m');

        return $this->rememberPresensi("presensi_db:konten:{$month}", $fresh, function () use ($month) {
            return $this->buildKontenRekap($month);
        });
    }

    private function buildKontenRekap(string $month): array
    {
        $start = Carbon::createFromFormat('Y-m', $month, self::TZ)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $startStr = $start->format('Y-m-d');
        $endStr = $end->format('Y-m-d');

        try {
            $settings = FeeSettings::first();
            $fypMinViews = (int) ($settings?->fypMinViews ?? 10000);

            $records = KontenRecord::with('user.division')
                ->whereBetween('tanggal', [$startStr, $endStr])
                ->orderBy('tanggal')
                ->get();

            $grouped = $records->groupBy('userId')->map(function ($userRecords, $userId) use ($fypMinViews, $settings) {
                $first = $userRecords->first();
                $totalKonten = $userRecords->count();
                $totalFoto = 0;
                $totalVideo = 0;
                $totalFyp = 0;
                $totalViews = 0;
                $totalFeeKonten = 0;
                $totalFeeFyp = 0;
                $totalFee = 0;
                $harian = [];

                foreach ($userRecords as $rec) {
                    $jenis = strtoupper((string) $rec->jenis);
                    if ($jenis === 'FOTO') {
                        $totalFoto++;
                    } else {
                        $totalVideo++;
                    }

                    $views = (int) $rec->views;
                    $isFyp = (bool) $rec->isFyp || ($views >= $fypMinViews);
                    // Flat 1x FYP bonus per content (never multiplied by views)
                    $feeKonten = (int) $rec->feeKonten;
                    $feeFyp = $isFyp ? (int) ($rec->feeFyp > 0 ? $rec->feeFyp : ($settings?->fypRatePerView ?? 0)) : 0;
                    $itemTotalFee = $feeKonten + $feeFyp;

                    if ($isFyp) {
                        $totalFyp++;
                    }
                    $totalViews += $views;
                    $totalFeeKonten += $feeKonten;
                    $totalFeeFyp += $feeFyp;
                    $totalFee += $itemTotalFee;

                    $day = $rec->tanggal;
                    $harian[$day]['items'][] = [
                        'id' => $rec->id,
                        'tanggal' => $day,
                        'platform' => $rec->platform,
                        'jenis' => $jenis,
                        'link' => $rec->link,
                        'views' => $views,
                        'isFyp' => $isFyp,
                        'feeKonten' => $feeKonten,
                        'feeFyp' => $feeFyp,
                        'totalFee' => $itemTotalFee,
                    ];
                }

                return [
                    'userId' => $userId,
                    'nama' => $first->user?->name ?? '-',
                    'divisi' => $first->user?->division?->name ?? '-',
                    'totalKonten' => $totalKonten,
                    'totalFoto' => $totalFoto,
                    'totalVideo' => $totalVideo,
                    'totalFyp' => $totalFyp,
                    'totalViews' => $totalViews,
                    'totalFeeKonten' => $totalFeeKonten,
                    'totalFeeFyp' => $totalFeeFyp,
                    'totalFee' => $totalFee,
                    'harian' => $harian,
                ];
            })->sortByDesc('totalKonten')->values()->all();

            return [
                'ok' => true,
                'error' => null,
                'bulan' => $month,
                'data' => [
                    'bulan' => $month,
                    'startDate' => $startStr,
                    'endDate' => $endStr,
                    'daysInMonth' => $start->daysInMonth,
                    'data' => $grouped,
                ],
            ];
        } catch (\Throwable $e) {
            Log::warning('PresensiDatabaseService::getKontenRekap failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'error' => 'Gagal memuat rekap konten dari database Presensi.',
                'bulan' => $month,
                'data' => [],
            ];
        }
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
            $offDays = 0;
            $overtime = 0;

            foreach ($daily as $day => $info) {
                if ($day < $startDate || $day > $endDate || !empty($info['isBeforeJoin'])) {
                    continue;
                }

                if (!empty($info['isOff']) || strtolower((string) ($info['status'] ?? '')) === 'off') {
                    $offDays++;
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
                'totalOffDays' => $offDays,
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

                foreach ($dayInfo['items'] ?? [] as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $totalKonten++;
                    if (strtoupper((string) ($item['jenis'] ?? '')) === 'FOTO') {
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
}
