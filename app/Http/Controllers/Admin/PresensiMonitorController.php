<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PresensiApiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PresensiMonitorController extends Controller
{
    public function __construct(private readonly PresensiApiService $presensiApi)
    {
    }

    public function index(Request $request): View
    {
        $date = $request->string('date')->toString() ?: null;
        $month = $request->string('month')->toString() ?: now()->format('Y-m');
        $fresh = $request->boolean('refresh');

        $bundle = $this->presensiApi->getMonitoringBundle($date, $month, $fresh);
        $daily = $bundle['daily'];

        return view('admin.presensi.index', [
            'daily' => $daily,
            'monthly' => $bundle['monthly'],
            'leaves' => $bundle['leaves'],
            'konten' => $bundle['konten'],
            'selectedDate' => $date ?? ($daily['date'] ?? now()->format('Y-m-d')),
            'selectedMonth' => $month,
        ]);
    }
}
