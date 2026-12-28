<?php

namespace App\Http\Controllers\Admin\Executive;

use App\Http\Controllers\Controller;
use App\Models\OfficeFile;
use App\Models\OfficeFileLog;
use App\Services\CmsService;
use App\Services\KasirApiService;
use App\Services\PresensiDatabaseService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly PresensiDatabaseService $presensiApi,
        private readonly KasirApiService $kasirApi,
        private readonly CmsService $cmsService
    ) {
    }

    public function index(): View
    {
        $presensiDaily = $this->presensiApi->getDailyReport();
        $kasirSummary = $this->kasirApi->getExecutiveSummary();
        $kasirTrend = $this->kasirApi->getDailyTrend(14);
        $webStatus = $this->cmsService->getWebStatusSummary();

        $totalFiles = OfficeFile::count();
        $recentLogs = OfficeFileLog::latest('created_at')->limit(5)->get();

        return view('admin.executive.dashboard', [
            'presensiDaily' => $presensiDaily,
            'kasirSummary' => $kasirSummary,
            'kasirTrend' => $kasirTrend,
            'webStatus' => $webStatus,
            'totalFiles' => $totalFiles,
            'recentLogs' => $recentLogs,
        ]);
    }
}
