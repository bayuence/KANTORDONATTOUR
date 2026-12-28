<?php

namespace App\Http\Controllers\Admin\SubBisnis\Kehadiran;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Services\PresensiDatabaseService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RingkasanKehadiranController extends Controller
{
    public function __construct(private readonly PresensiDatabaseService $presensiApi)
    {
    }

    public function index(Request $request): View
    {
        $date = $request->string('date')->toString() ?: null;
        $month = $request->string('month')->toString() ?: now()->format('Y-m');
        $fresh = $request->boolean('refresh') || $request->header('X-Live-Refresh') === '1';

        try {
            $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth()->format('Y-m-d');
            $monthEnd = Carbon::createFromFormat('Y-m', $month)->endOfMonth()->format('Y-m-d');
        } catch (\Throwable) {
            $month = now()->format('Y-m');
            $monthStart = now()->startOfMonth()->format('Y-m-d');
            $monthEnd = now()->endOfMonth()->format('Y-m-d');
        }

        $startDate = $request->string('start_date')->toString() ?: $monthStart;
        $endDate = $request->string('end_date')->toString() ?: $monthEnd;
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $bundle = $this->presensiApi->getMonitoringBundle($date, $month, $fresh);
        $daily = $bundle['daily'];
        $monthly = $bundle['monthly'];
        $konten = $bundle['konten'];

        $monthlyUsers = $this->presensiApi->summarizeMonthlyRange($monthly['users'] ?? [], $startDate, $endDate);
        $kontenUsers = $this->presensiApi->summarizeKontenRange($konten['data']['data'] ?? [], $startDate, $endDate);

        return view('admin.sub-bisnis.kehadiran.index', [
            'daily' => $daily,
            'monthly' => $monthly,
            'monthlyUsers' => $monthlyUsers,
            'leaves' => $bundle['leaves'],
            'konten' => $konten,
            'kontenUsers' => $kontenUsers,
            'selectedDate' => $date ?? ($daily['date'] ?? now()->format('Y-m-d')),
            'selectedMonth' => $month,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    public function photo(string $type, string $id): JsonResponse
    {
        $record = match ($type) {
            'attendance' => Attendance::select(['id', 'photo'])->find($id),
            'leave' => LeaveRequest::select(['id', 'photo'])->find($id),
            default => null,
        };

        if (!$record || empty($record->photo)) {
            return response()->json([
                'ok' => false,
                'message' => 'Foto bukti tidak tersedia.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'photo' => $record->photo,
        ]);
    }
}
