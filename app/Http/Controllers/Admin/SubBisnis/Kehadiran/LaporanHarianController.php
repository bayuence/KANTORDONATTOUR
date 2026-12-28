<?php

namespace App\Http\Controllers\Admin\SubBisnis\Kehadiran;

use App\Http\Controllers\Controller;
use App\Services\PresensiDatabaseService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanHarianController extends Controller
{
    public function __construct(private readonly PresensiDatabaseService $presensiDb)
    {
    }

    public function index(Request $request): View
    {
        $date = $request->string('date')->toString() ?: now('Asia/Jakarta')->format('Y-m-d');
        $statusFilter = $request->string('status')->toString() ?: 'all';
        $divisionFilter = trim($request->string('division')->toString());
        $search = trim($request->string('q')->toString());

        $daily = $this->presensiDb->getDailyReport($date, $request->boolean('refresh'));
        $allItems = collect($daily['items'] ?? []);

        $divisions = $allItems->pluck('user.division.name')->filter()->unique()->sort()->values();

        $items = $allItems->filter(function (array $row) use ($statusFilter, $divisionFilter, $search) {
            if ($divisionFilter !== '' && ($row['user']['division']['name'] ?? '') !== $divisionFilter) {
                return false;
            }
            if ($search !== '' && !str_contains(mb_strtolower((string) ($row['user']['name'] ?? '')), mb_strtolower($search))) {
                return false;
            }

            $present = !empty($row['inRecord']);
            $late = !empty($row['isLate']);

            return match ($statusFilter) {
                'present' => $present,
                'ontime' => $present && !$late,
                'late' => $present && $late,
                'absent' => !$present,
                default => true,
            };
        })->values();

        return view('admin.sub-bisnis.kehadiran.laporan-harian', [
            'daily' => $daily,
            'items' => $items,
            'divisions' => $divisions,
            'selectedDate' => $date,
            'statusFilter' => $statusFilter,
            'divisionFilter' => $divisionFilter,
            'search' => $search,
        ]);
    }
}
