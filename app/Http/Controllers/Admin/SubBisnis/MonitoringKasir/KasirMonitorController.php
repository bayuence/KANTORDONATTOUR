<?php

namespace App\Http\Controllers\Admin\SubBisnis\MonitoringKasir;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePosSaleRequest;
use App\Models\PosDailySale;
use App\Models\PosOutlet;
use App\Services\KasirApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KasirMonitorController extends Controller
{
    public function __construct(private readonly KasirApiService $kasirApi)
    {
    }

    public function index(Request $request): View
    {
        $month = $request->string('month')->toString() ?: now()->format('Y-m');

        return view('admin.sub-bisnis.monitoring-kasir.index', [
            'summary' => $this->kasirApi->getExecutiveSummary(),
            'trend' => $this->kasirApi->getDailyTrend(14),
            'outletEvaluation' => $this->kasirApi->getOutletEvaluation($month),
            'topProducts' => $this->kasirApi->getTopProducts($month),
            'outlets' => PosOutlet::where('is_active', true)->orderBy('name')->get(),
            'recentSales' => PosDailySale::with('outlet')->latest('sale_date')->limit(15)->get(),
            'selectedMonth' => $month,
        ]);
    }

    public function unit(string $unit): View
    {
        $titles = [
            'donattour' => 'Kasir Donattour',
            'serba-baking' => 'Kasir Serba Baking',
            'ayam-goreng-bawang-putih' => 'Kasir Ayam Goreng Bawang Putih',
        ];

        abort_unless(isset($titles[$unit]), 404);

        return view('admin.sub-bisnis.monitoring-kasir.placeholder', [
            'unitTitle' => $titles[$unit],
            'unitSlug' => $unit,
        ]);
    }

    public function storeSale(StorePosSaleRequest $request): RedirectResponse
    {
        $this->kasirApi->recordManualSale($request->validated());

        return back()->with('success', 'Data penjualan harian outlet berhasil disimpan.');
    }

    public function syncApi(): RedirectResponse
    {
        $result = $this->kasirApi->syncFromExternalApi();

        return back()->with($result['ok'] ? 'success' : 'warning', $result['message']);
    }
}
