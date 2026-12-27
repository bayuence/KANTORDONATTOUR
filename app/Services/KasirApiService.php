<?php

namespace App\Services;

use App\Models\PosDailySale;
use App\Models\PosOutlet;
use App\Models\PosTopProduct;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KasirApiService
{
    private string $baseUrl;
    private string $token;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = (string) config('kantordonattour.kasir.base_url', '');
        $this->token = (string) config('kantordonattour.kasir.token', '');
        $this->timeout = (int) config('kantordonattour.kasir.timeout', 12);
    }

    public function isExternalApiConfigured(): bool
    {
        return $this->baseUrl !== '';
    }

    public function getExecutiveSummary(): array
    {
        $today = Carbon::today();
        $monthStart = Carbon::today()->startOfMonth();

        $todaySales = PosDailySale::whereDate('sale_date', $today)->get();
        $monthSales = PosDailySale::whereBetween('sale_date', [$monthStart, $today])->get();
        $outlets = PosOutlet::where('is_active', true)->get();

        $todayRevenue = (float) $todaySales->sum('net_revenue');
        $todayTarget = (float) $outlets->sum('daily_target');
        $monthRevenue = (float) $monthSales->sum('net_revenue');
        $monthTarget = (float) $outlets->sum('monthly_target');
        $todayTransactions = (int) $todaySales->sum('transaction_count');

        return [
            'today_revenue' => $todayRevenue,
            'today_target' => $todayTarget,
            'today_achievement_pct' => $todayTarget > 0 ? round(($todayRevenue / $todayTarget) * 100, 1) : 0,
            'today_transactions' => $todayTransactions,
            'avg_basket' => $todayTransactions > 0 ? round($todayRevenue / $todayTransactions, 0) : 0,
            'month_revenue' => $monthRevenue,
            'month_target' => $monthTarget,
            'month_achievement_pct' => $monthTarget > 0 ? round(($monthRevenue / $monthTarget) * 100, 1) : 0,
            'active_outlets' => $outlets->count(),
            'external_connected' => $this->isExternalApiConfigured(),
        ];
    }

    public function getDailyTrend(int $days = 14): array
    {
        $start = Carbon::today()->subDays($days - 1);
        $sales = PosDailySale::with('outlet')
            ->where('sale_date', '>=', $start)
            ->orderBy('sale_date')
            ->get();

        $dates = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $dates[] = Carbon::today()->subDays($i)->format('Y-m-d');
        }

        $outlets = PosOutlet::where('is_active', true)->orderBy('name')->get();
        $datasets = [];

        foreach ($outlets as $outlet) {
            $outletMap = $sales->where('pos_outlet_id', $outlet->id)
                ->keyBy(fn ($row) => $row->sale_date->format('Y-m-d'));

            $datasets[] = [
                'outlet' => $outlet->name,
                'code' => $outlet->code,
                'values' => array_map(fn ($d) => (float) ($outletMap[$d]->net_revenue ?? 0), $dates),
            ];
        }

        $totalsByDay = array_map(function ($d) use ($sales) {
            return (float) $sales->filter(fn ($row) => $row->sale_date->format('Y-m-d') === $d)->sum('net_revenue');
        }, $dates);

        return [
            'labels' => array_map(fn ($d) => Carbon::parse($d)->format('d M'), $dates),
            'dates' => $dates,
            'totals' => $totalsByDay,
            'outlets' => $datasets,
        ];
    }

    public function getOutletEvaluation(?string $month = null): array
    {
        $monthDate = $month ? Carbon::createFromFormat('Y-m', $month) : Carbon::today();
        $start = $monthDate->copy()->startOfMonth();
        $end = $monthDate->copy()->endOfMonth();

        return PosOutlet::where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (PosOutlet $outlet) use ($start, $end) {
                $sales = PosDailySale::where('pos_outlet_id', $outlet->id)
                    ->whereBetween('sale_date', [$start, $end])
                    ->get();

                $revenue = (float) $sales->sum('net_revenue');
                $tx = (int) $sales->sum('transaction_count');
                $target = (float) $outlet->monthly_target;

                return [
                    'outlet' => $outlet,
                    'revenue' => $revenue,
                    'transactions' => $tx,
                    'avg_basket' => $tx > 0 ? round($revenue / $tx, 0) : 0,
                    'cash_total' => (float) $sales->sum('cash_total'),
                    'non_cash_total' => (float) $sales->sum('non_cash_total'),
                    'achievement_pct' => $target > 0 ? round(($revenue / $target) * 100, 1) : 0,
                ];
            })
            ->all();
    }

    public function getTopProducts(?string $month = null): \Illuminate\Support\Collection
    {
        $period = $month ?: Carbon::today()->format('Y-m');
        return PosTopProduct::with('outlet')
            ->where('period_month', $period)
            ->orderByDesc('qty_sold')
            ->get();
    }

    public function recordManualSale(array $data): PosDailySale
    {
        $tx = max(0, (int) $data['transaction_count']);
        $net = (float) $data['net_revenue'];

        return PosDailySale::updateOrCreate(
            [
                'pos_outlet_id' => $data['pos_outlet_id'],
                'sale_date' => $data['sale_date'],
            ],
            [
                'gross_revenue' => (float) ($data['gross_revenue'] ?? $net),
                'net_revenue' => $net,
                'transaction_count' => $tx,
                'average_basket' => $tx > 0 ? round($net / $tx, 2) : 0,
                'cash_total' => (float) ($data['cash_total'] ?? 0),
                'non_cash_total' => (float) ($data['non_cash_total'] ?? $net),
                'notes' => $data['notes'] ?? null,
                'source' => 'manual',
            ]
        );
    }

    /**
     * Pull latest daily sales from external POS API if configured.
     */
    public function syncFromExternalApi(): array
    {
        if (!$this->isExternalApiConfigured()) {
            return [
                'ok' => false,
                'message' => 'KASIR_API_URL belum dikonfigurasi di file .env. Menggunakan data lokal MySQL.',
            ];
        }

        try {
            $request = Http::timeout($this->timeout)->acceptJson();
            if ($this->token !== '') {
                $request = $request->withToken($this->token);
            }

            $response = $request->get("{$this->baseUrl}/daily-sales");
            if (!$response->successful()) {
                return [
                    'ok' => false,
                    'message' => 'API Kasir mengembalikan status HTTP ' . $response->status(),
                ];
            }

            $items = $response->json('data') ?? $response->json('items') ?? [];
            $synced = 0;

            foreach ($items as $row) {
                if (empty($row['outlet_code']) || empty($row['sale_date'])) {
                    continue;
                }
                $outlet = PosOutlet::where('code', $row['outlet_code'])->first();
                if (!$outlet) {
                    continue;
                }

                $tx = (int) ($row['transaction_count'] ?? 0);
                $net = (float) ($row['net_revenue'] ?? 0);

                PosDailySale::updateOrCreate(
                    ['pos_outlet_id' => $outlet->id, 'sale_date' => $row['sale_date']],
                    [
                        'gross_revenue' => (float) ($row['gross_revenue'] ?? $net),
                        'net_revenue' => $net,
                        'transaction_count' => $tx,
                        'average_basket' => $tx > 0 ? round($net / $tx, 2) : 0,
                        'cash_total' => (float) ($row['cash_total'] ?? 0),
                        'non_cash_total' => (float) ($row['non_cash_total'] ?? $net),
                        'source' => 'api',
                    ]
                );
                $synced++;
            }

            return [
                'ok' => true,
                'message' => "Berhasil sinkronisasi {$synced} data penjualan dari API Kasir.",
            ];
        } catch (\Throwable $e) {
            Log::error('Kasir API sync failed', ['error' => $e->getMessage()]);
            return [
                'ok' => false,
                'message' => 'Gagal terhubung ke API Kasir: ' . $e->getMessage(),
            ];
        }
    }
}
