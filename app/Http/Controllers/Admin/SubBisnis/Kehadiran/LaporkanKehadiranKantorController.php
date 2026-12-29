<?php

namespace App\Http\Controllers\Admin\SubBisnis\Kehadiran;

use App\Http\Controllers\Controller;
use App\Models\KantorReport;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Services\PresensiDatabaseService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporkanKehadiranKantorController extends Controller
{
    public function index(Request $request, PresensiDatabaseService $presensi): View
    {
        KantorReport::ensureTableExists();
        [$startDate, $endDate] = $this->resolveDateRange($request);
        $reportData = $this->buildRangeReportData($startDate, $endDate, $presensi);

        $sentReports = KantorReport::where('category', 'kehadiran')
            ->latest()
            ->limit(20)
            ->get();

        return view('admin.sub-bisnis.kehadiran.laporkan-kehadiran-kantor', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'metrics' => $reportData['metrics'],
            'rekapRows' => $reportData['rekapRows'],
            'rowDetails' => $reportData['rowDetails'],
            'leaveRows' => $reportData['leaveRows'],
            'sentReports' => $sentReports,
        ]);
    }

    public function store(Request $request, PresensiDatabaseService $presensi): RedirectResponse
    {
        KantorReport::ensureTableExists();
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih kecil dari tanggal awal.',
        ]);

        $startDate = $validated['start_date'];
        $endDate = $validated['end_date'];
        $notes = trim((string) ($validated['notes'] ?? '')) ?: null;

        $reportData = $this->buildRangeReportData($startDate, $endDate, $presensi);

        $startLabel = Carbon::parse($startDate, 'Asia/Jakarta')->translatedFormat('d M Y');
        $endLabel = Carbon::parse($endDate, 'Asia/Jakarta')->translatedFormat('d M Y');
        $title = "Laporan Rekap Kehadiran ({$startLabel} s/d {$endLabel})";

        KantorReport::create([
            'category' => 'kehadiran',
            'report_type' => 'rekap_kehadiran',
            'title' => $title,
            'period_label' => "{$startDate} s/d {$endDate}",
            'notes' => $notes,
            'payload' => [
                'metrics' => $reportData['metrics'],
                'rows' => $reportData['rekapRows'],
                'details' => $reportData['rowDetails'],
                'leave_rows' => $reportData['leaveRows'],
            ],
            'status' => 'pending',
            'reported_by' => auth()->user()?->name ?? 'Admin',
        ]);

        return redirect()
            ->route('admin.presensi.laporkan-kehadiran-kantor', [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ])
            ->with('status', "Laporan \"{$title}\" berhasil dikirim ke menu Terima Laporan → Laporan Kehadiran.");
    }

    private function resolveDateRange(Request $request): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $defaultStart = $now->copy()->startOfMonth()->format('Y-m-d');
        $defaultEnd = $now->format('Y-m-d');

        $startDate = (string) $request->input('start_date', $defaultStart);
        $endDate = (string) $request->input('end_date', $defaultEnd);

        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        return [$startDate, $endDate];
    }

    private function buildRangeReportData(string $startDate, string $endDate, PresensiDatabaseService $presensi): array
    {
        $start = Carbon::parse($startDate, 'Asia/Jakarta');
        $end = Carbon::parse($endDate, 'Asia/Jakarta');

        $months = [];
        $cursor = $start->copy()->startOfMonth();
        $endMonth = $end->copy()->startOfMonth();
        while ($cursor->lte($endMonth)) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        $mergedByUser = [];
        foreach ($months as $month) {
            $monthly = $presensi->getMonthlyDetail($month);
            foreach ($monthly['users'] ?? [] as $entry) {
                $uid = $entry['user']['id'] ?? $entry['user']['name'] ?? uniqid('u_', true);
                if (!isset($mergedByUser[$uid])) {
                    $mergedByUser[$uid] = $entry;
                } else {
                    $mergedByUser[$uid]['dailyData'] = array_merge(
                        $mergedByUser[$uid]['dailyData'] ?? [],
                        $entry['dailyData'] ?? []
                    );
                }
            }
        }

        $summarized = $presensi->summarizeMonthlyRange(array_values($mergedByUser), $startDate, $endDate);

        // Fetch leave requests with photo flag (without loading base64 photo)
        $leaveRows = [];
        $leavesByUserDate = [];
        try {
            $leaves = LeaveRequest::with('user.division')
                ->select(['id', 'userId', 'requestDate', 'reason', 'status', 'type', 'approvedBy'])
                ->selectRaw("CASE WHEN photo IS NOT NULL AND photo != '' THEN 1 ELSE 0 END as has_photo")
                ->whereBetween('requestDate', [$startDate, $endDate])
                ->orderBy('requestDate')
                ->get();

            foreach ($leaves as $lv) {
                $item = [
                    'id' => $lv->id,
                    'tanggal' => $lv->requestDate,
                    'nama' => $lv->user?->name ?? '-',
                    'divisi' => $lv->user?->division?->name ?? '-',
                    'jenis' => strtoupper((string) ($lv->type ?? 'izin')),
                    'status' => strtoupper((string) ($lv->status ?? 'pending')),
                    'keterangan' => $lv->reason ?: '-',
                    'has_photo' => (bool) ($lv->has_photo ?? false),
                    'photo_url' => route('admin.presensi.photo', ['type' => 'leave', 'id' => $lv->id]),
                ];
                $leaveRows[] = $item;
                $leavesByUserDate[$lv->userId][$lv->requestDate] = $item;
            }
        } catch (\Throwable) {
        }

        // Fetch overtime records in range
        $overtimeByUser = [];
        try {
            $overtimes = Overtime::whereBetween('date', [$startDate, $endDate])
                ->orderBy('date')
                ->get();
            foreach ($overtimes as $ot) {
                $otSec = max(0, (int) ($ot->durationMinutes ?? 0) * 60);
                $otH = intdiv($otSec, 3600);
                $otM = intdiv($otSec % 3600, 60);
                $otS = $otSec % 60;
                $overtimeByUser[$ot->userId][] = [
                    'tanggal' => $ot->date,
                    'durasi' => "{$otH} jam {$otM} menit {$otS} detik",
                    'catatan' => $ot->note ?: '-',
                    'status' => strtoupper((string) ($ot->status ?? 'pending')),
                ];
            }
        } catch (\Throwable) {
        }

        $rekapRows = [];
        $rowDetails = [];
        $totals = [
            'karyawan' => count($summarized),
            'hadir' => 0,
            'telat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alpha' => 0,
            'lembur' => 0,
        ];

        foreach ($summarized as $idx => $row) {
            $s = $row['summary'] ?? [];
            $userId = $row['user']['id'] ?? null;
            $hadir = (int) ($s['totalPresent'] ?? 0);
            $telat = (int) ($s['totalLateCount'] ?? 0);
            $izin = (int) ($s['totalIzin'] ?? 0);
            $sakit = (int) ($s['totalSakit'] ?? 0);
            $alpha = (int) ($s['totalAbsent'] ?? 0);
            $lembur = (int) ($s['totalOvertimeDays'] ?? 0);

            $totals['hadir'] += $hadir;
            $totals['telat'] += $telat;
            $totals['izin'] += $izin;
            $totals['sakit'] += $sakit;
            $totals['alpha'] += $alpha;
            $totals['lembur'] += $lembur;

            $rekapRows[] = [
                'nama' => $row['user']['name'] ?? '-',
                'divisi' => $row['user']['division']['name'] ?? '-',
                'hari_kerja' => (int) ($s['totalWorkDays'] ?? 0),
                'hadir' => $hadir,
                'telat' => $telat,
                'izin' => $izin,
                'sakit' => $sakit,
                'alpha' => $alpha,
                'libur' => (int) ($s['totalOffDays'] ?? 0),
                'lembur' => $lembur,
                'persentase' => ($s['presencePercent'] ?? 0) . '%',
            ];

            $details = [
                'hadir' => [],
                'telat' => [],
                'izin' => [],
                'sakit' => [],
                'alpha' => [],
                'libur' => [],
                'lembur' => $userId && isset($overtimeByUser[$userId]) ? $overtimeByUser[$userId] : [],
            ];

            foreach ($row['dailyData'] ?? [] as $day => $info) {
                if ($day < $startDate || $day > $endDate || !empty($info['isBeforeJoin'])) {
                    continue;
                }
                $status = strtolower((string) ($info['status'] ?? ''));
                if ($status === 'upcoming') {
                    continue;
                }

                if (!empty($info['isOff']) || $status === 'off') {
                    $details['libur'][] = [
                        'tanggal' => $day,
                        'shift' => $info['shiftName'] ?? 'OFF',
                    ];
                    continue;
                }

                if (!empty($info['inTime']) || $status === 'present' || $status === 'late') {
                    $details['hadir'][] = [
                        'tanggal' => $day,
                        'shift' => $info['shiftName'] ?? '-',
                        'in' => $info['inTime'] ?? '-',
                        'out' => $info['outTime'] ?? '-',
                        'durasi' => $info['workDuration'] ?? '-',
                    ];
                    if (!empty($info['isLate']) || $status === 'late') {
                        $details['telat'][] = [
                            'tanggal' => $day,
                            'shift' => $info['shiftName'] ?? '-',
                            'in' => $info['inTime'] ?? '-',
                            'telat' => $info['inDelta'] ?? '-',
                        ];
                    }
                } elseif ($status === 'izin') {
                    $lv = $userId ? ($leavesByUserDate[$userId][$day] ?? null) : null;
                    $details['izin'][] = [
                        'tanggal' => $day,
                        'status' => $lv['status'] ?? 'APPROVED',
                        'keterangan' => $lv['keterangan'] ?? ('Jadwal Shift: ' . ($info['shiftName'] ?? 'IZIN')),
                        'has_photo' => $lv['has_photo'] ?? false,
                        'photo_url' => $lv['photo_url'] ?? null,
                    ];
                } elseif ($status === 'sakit') {
                    $lv = $userId ? ($leavesByUserDate[$userId][$day] ?? null) : null;
                    $details['sakit'][] = [
                        'tanggal' => $day,
                        'status' => $lv['status'] ?? 'APPROVED',
                        'keterangan' => $lv['keterangan'] ?? ('Jadwal Shift: ' . ($info['shiftName'] ?? 'SAKIT')),
                        'has_photo' => $lv['has_photo'] ?? false,
                        'photo_url' => $lv['photo_url'] ?? null,
                    ];
                } else {
                    $details['alpha'][] = [
                        'tanggal' => $day,
                        'shift' => $info['shiftName'] ?? '-',
                    ];
                }

                if (!empty($info['isOvertime']) && empty($overtimeByUser[$userId])) {
                    $details['lembur'][] = [
                        'tanggal' => $day,
                        'durasi' => $info['overtimeLabel'] ?? '-',
                        'catatan' => '-',
                        'status' => 'APPROVED',
                    ];
                }
            }

            $rowDetails[$idx] = $details;
        }

        return [
            'metrics' => [
                'Total Karyawan' => $totals['karyawan'],
                'Total Hadir' => $totals['hadir'],
                'Total Terlambat' => $totals['telat'],
                'Total Izin' => $totals['izin'],
                'Total Sakit' => $totals['sakit'],
                'Total Alpha' => $totals['alpha'],
            ],
            'rekapRows' => $rekapRows,
            'rowDetails' => $rowDetails,
            'leaveRows' => $leaveRows,
        ];
    }
}
