<?php

namespace App\Http\Controllers\Admin\SubBisnis\Kehadiran;

use App\Http\Controllers\Controller;
use App\Services\PresensiDatabaseService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapBulananController extends Controller
{
    public function __construct(private readonly PresensiDatabaseService $presensiDb)
    {
    }

    private function resolvePeriod(Request $request): array
    {
        $month = $request->string('month')->toString() ?: now('Asia/Jakarta')->format('Y-m');
        try {
            $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->format('Y-m-d');
            $monthEnd = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->format('Y-m-d');
        } catch (\Throwable) {
            $month = now('Asia/Jakarta')->format('Y-m');
            $monthStart = now('Asia/Jakarta')->startOfMonth()->format('Y-m-d');
            $monthEnd = now('Asia/Jakarta')->endOfMonth()->format('Y-m-d');
        }

        $startDate = $request->string('start_date')->toString() ?: $monthStart;
        $endDate = $request->string('end_date')->toString() ?: $monthEnd;
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        return [$month, $startDate, $endDate];
    }

    public function index(Request $request): View
    {
        [$month, $startDate, $endDate] = $this->resolvePeriod($request);
        $divisionFilter = trim($request->string('division')->toString());

        $monthly = $this->presensiDb->getMonthlyDetail($month, $request->boolean('refresh'));
        $users = $this->presensiDb->summarizeMonthlyRange($monthly['users'] ?? [], $startDate, $endDate);

        $divisions = collect($users)->pluck('user.division.name')->filter()->unique()->sort()->values();
        if ($divisionFilter !== '') {
            $users = array_values(array_filter(
                $users,
                fn (array $u) => ($u['user']['division']['name'] ?? '') === $divisionFilter
            ));
        }

        return view('admin.sub-bisnis.kehadiran.rekap-bulanan', [
            'monthly' => $monthly,
            'monthlyUsers' => $users,
            'divisions' => $divisions,
            'selectedMonth' => $month,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'divisionFilter' => $divisionFilter,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$month, $startDate, $endDate] = $this->resolvePeriod($request);
        $monthly = $this->presensiDb->getMonthlyDetail($month, true);
        $users = $this->presensiDb->summarizeMonthlyRange($monthly['users'] ?? [], $startDate, $endDate);
        $days = array_values(array_filter($monthly['days'] ?? [], fn ($d) => $d >= $startDate && $d <= $endDate));

        $filename = "rekap-presensi-{$month}.csv";

        return response()->streamDownload(function () use ($users, $days) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $header = ['No', 'Nama', 'Divisi', 'Hadir', 'Hari Kerja', 'Telat', 'Izin', 'Sakit', 'Libur', 'Alpha', 'Lembur', 'Kehadiran (%)'];
            foreach ($days as $day) {
                $header[] = "{$day} IN";
                $header[] = "{$day} OUT";
                $header[] = "{$day} Lembur";
                $header[] = "{$day} Waktu";
            }
            fputcsv($out, $header);

            foreach ($users as $idx => $u) {
                $sum = $u['summary'] ?? [];
                $row = [
                    $idx + 1,
                    $u['user']['name'] ?? '-',
                    $u['user']['division']['name'] ?? '-',
                    $sum['totalPresent'] ?? 0,
                    $sum['totalWorkDays'] ?? 0,
                    $sum['totalLateCount'] ?? 0,
                    $sum['totalIzin'] ?? 0,
                    $sum['totalSakit'] ?? 0,
                    $sum['totalOffDays'] ?? 0,
                    $sum['totalAbsent'] ?? 0,
                    $sum['totalOvertimeDays'] ?? 0,
                    ($sum['presencePercent'] ?? 0) . '%',
                ];

                $dMap = $u['dailyData'] ?? [];
                foreach ($days as $day) {
                    $info = $dMap[$day] ?? [];
                    $st = strtolower((string) ($info['status'] ?? ''));
                    if (!empty($info['isOff']) || $st === 'off') {
                        array_push($row, 'OFF', 'OFF', '-', '-');
                    } elseif ($st === 'izin' || $st === 'sakit') {
                        $lbl = strtoupper($st);
                        array_push($row, $lbl, $lbl, '-', '-');
                    } elseif (empty($info['inTime']) && $st === 'absent') {
                        array_push($row, 'TIDAK HADIR', '-', '-', '-');
                    } else {
                        array_push(
                            $row,
                            $info['inTime'] ?? '-',
                            $info['outTime'] ?? '-',
                            $info['overtimeLabel'] ?? '-',
                            $info['workDuration'] ?? '-'
                        );
                    }
                }
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
