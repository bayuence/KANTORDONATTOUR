<?php

namespace App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih;

use App\Http\Controllers\Controller;
use App\Services\AyamBridgeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function index(Request $request, AyamBridgeService $bridge): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $startDate = (string) $request->input('start_date', $now->copy()->startOfMonth()->format('Y-m-d'));
        $endDate = (string) $request->input('end_date', $now->format('Y-m-d'));
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }
        $outletId = $request->input('outlet_id');

        $error = null;
        $outlets = [];
        $summary = [
            'jumlah_transaksi' => 0,
            'omzet' => 0,
            'tunai' => 0,
            'qris' => 0,
            'transfer' => 0,
            'total_hpp' => 0,
            'pengeluaran_toko' => 0,
            'kerugian_produk_sisa' => 0,
            'keuntungan_bersih' => 0,
            'total_kas_awal' => 0,
            'pengeluaran_tunai' => 0,
            'uang_fisik_laci' => 0,
            'uang_awal_list' => [],
            'top_menus' => [],
            'performa_cabang' => [],
        ];

        try {
            $outlets = $bridge->getOutlets();
            $summary = $bridge->getLaporanSummary($startDate, $endDate, $outletId ?: null);
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return view('admin.sub-bisnis.ayam-goreng-bawang-putih.laporan', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'outletId' => $outletId,
            'outlets' => $outlets,
            'summary' => $summary,
            'error' => $error,
        ]);
    }
}
